<?php
declare(strict_types=1);

const RUTS_PRUEBA = ['20900008-K', '20900013-2', '20900014-0'];

function insertarPacientePrueba(mysqli $conn, string $rut, string $nombre, string $apellido = 'Prueba Pest'): int
{
    $stmt = $conn->prepare('INSERT INTO pacientes (rut, nombre, apellido) VALUES (?, ?, ?)');
    $stmt->bind_param('sss', $rut, $nombre, $apellido);
    $stmt->execute();
    $stmt->close();

    return (int) $conn->insert_id;
}

function insertarBiopsiaPrueba(mysqli $conn, int $idPaciente): int
{
    $stmt = $conn->prepare("INSERT INTO biopsias (id_paciente, organo, fecha_ingreso) VALUES (?, 'Tiroides', CURDATE())");
    $stmt->bind_param('i', $idPaciente);
    $stmt->execute();
    $stmt->close();

    return (int) $conn->insert_id;
}

function pacientePorRut(mysqli $conn, string $rut): ?array
{
    $stmt = $conn->prepare('SELECT * FROM pacientes WHERE rut = ?');
    $stmt->bind_param('s', $rut);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

function contarPacientesPorRut(mysqli $conn, string $rut): int
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS n FROM pacientes WHERE rut = ?');
    $stmt->bind_param('s', $rut);
    $stmt->execute();
    $n = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();

    return $n;
}

function auditoriaDeBiopsia(mysqli $conn, int $idBiopsia, string $accion): array
{
    $stmt = $conn->prepare('SELECT * FROM auditoria_biopsias WHERE id_biopsia = ? AND accion = ? ORDER BY id_auditoria DESC');
    $stmt->bind_param('is', $idBiopsia, $accion);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

function postPaciente(string $rut, string $nombre, string $apellido): array
{
    return [
        'save_paciente'    => '1',
        'id_paciente_edit' => '',
        'rut'              => $rut,
        'nombre'           => $nombre,
        'apellido'         => $apellido,
        'fecha_nacimiento' => '',
        'telefono'         => '',
        'correo'           => '',
        'direccion'        => '',
        'prevision'        => 'FONASA',
    ];
}

function limpiarDatosPrueba(mysqli $conn): void
{
    $borrar = $conn->prepare('DELETE FROM pacientes WHERE rut = ?');
    foreach (RUTS_PRUEBA as $rut) {
        $borrar->bind_param('s', $rut);
        $borrar->execute();
    }
    $borrar->close();
    $_POST = [];
    $_SESSION = [];
}

beforeEach(function () {
    $this->conn = conexionPrueba();
    limpiarDatosPrueba($this->conn);
    $_SESSION = ['user' => 'admin', 'rol' => 'JEFE', 'id' => 1];
});

afterEach(function () {
    limpiarDatosPrueba($this->conn);
});

it('CP-08 (+) guarda el paciente con el RUT sin puntos, K mayúscula y nombre capitalizado', function () {
    $_POST = postPaciente(' 20.900.008-k ', 'juan', 'pérez soto');

    $resultado = procesarAcciones($this->conn);
    $paciente = pacientePorRut($this->conn, '20900008-K');

    expect($resultado['type'])->toBe('success')
        ->and($paciente)->not->toBeNull()
        ->and($paciente['nombre'])->toBe('Juan')
        ->and($paciente['apellido'])->toBe('Pérez Soto')
        ->and($paciente['prevision'])->toBe('FONASA');
});

it('CP-08 (−) rechaza un RUT duplicado con mensaje controlado y no lo inserta', function () {
    insertarPacientePrueba($this->conn, '20900008-K', 'Paciente Original');
    $_POST = postPaciente('20.900.008-k', 'Paciente', 'Clon');

    $resultado = procesarAcciones($this->conn);

    expect($resultado['type'])->toBe('danger')
        ->and($resultado['msg'])->toContain('RUT ingresado ya pertenezca a otro paciente')
        ->and(contarPacientesPorRut($this->conn, '20900008-K'))->toBe(1);
});

it('CP-13 (+) al registrar una biopsia el trigger guarda INSERT y el estado Pendiente', function () {
    $idPaciente = insertarPacientePrueba($this->conn, '20900013-2', 'Auditoria');
    $_POST = [
        'save_biopsia'    => '1',
        'id_biopsia_edit' => '',
        'id_paciente'     => (string) $idPaciente,
        'organo'          => 'Pulmón',
        'fecha_ingreso'   => date('Y-m-d'),
        'observaciones'   => 'CP-13',
        'estado'          => 'Pendiente',
    ];

    expect(procesarAcciones($this->conn)['type'])->toBe('success');

    $idBiopsia = (int) $this->conn->insert_id;
    $log = auditoriaDeBiopsia($this->conn, $idBiopsia, 'INSERT');

    expect($log)->toHaveCount(1)
        ->and($log[0]['estado_anterior'])->toBeNull()
        ->and($log[0]['estado_nuevo'])->toBe('Pendiente');
});

it('CP-13 (−) si el registro falla por un paciente inexistente, no queda registro en la auditoría', function () {
    $antes = (int) $this->conn->query('SELECT COUNT(*) AS n FROM auditoria_biopsias')->fetch_assoc()['n'];
    $_POST = [
        'save_biopsia'    => '1',
        'id_biopsia_edit' => '',
        'id_paciente'     => '999999',
        'organo'          => 'Pulmón',
        'fecha_ingreso'   => date('Y-m-d'),
        'observaciones'   => 'CP-13 negativo',
        'estado'          => 'Pendiente',
    ];

    $resultado = procesarAcciones($this->conn);
    $despues = (int) $this->conn->query('SELECT COUNT(*) AS n FROM auditoria_biopsias')->fetch_assoc()['n'];

    expect($resultado['type'])->toBe('danger')
        ->and($despues)->toBe($antes);
});

it('CP-14 (+) al eliminar una biopsia queda el registro DELETE con su estado anterior', function () {
    $idPaciente = insertarPacientePrueba($this->conn, '20900014-0', 'Biopsia a Borrar');
    $idBiopsia = insertarBiopsiaPrueba($this->conn, $idPaciente);
    $_POST = ['delete_biopsia' => '1', 'id_biopsia' => (string) $idBiopsia];

    $resultado = procesarAcciones($this->conn);
    $log = auditoriaDeBiopsia($this->conn, $idBiopsia, 'DELETE');
    $existe = (int) $this->conn->query("SELECT COUNT(*) AS n FROM biopsias WHERE id_biopsia = {$idBiopsia}")->fetch_assoc()['n'];

    expect($resultado['type'])->toBe('warning')
        ->and($existe)->toBe(0)
        ->and($log)->toHaveCount(1)
        ->and($log[0]['estado_anterior'])->toBe('Pendiente')
        ->and($log[0]['estado_nuevo'])->toBeNull();
});
