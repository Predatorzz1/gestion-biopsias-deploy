<?php
declare(strict_types=1);

use App\BiopsiaService;
use App\PacienteService;

beforeEach(function () {
    $_POST = [];
    $_SESSION = [];
});

afterEach(function () {
    Mockery::close();
});

function stmtExitoso()
{
    $stmt = Mockery::mock(mysqli_stmt::class);
    $stmt->shouldReceive('bind_param')->andReturn(true);
    $stmt->shouldReceive('execute')->andReturn(true);
    $stmt->shouldReceive('close')->andReturn(true);

    return $stmt;
}

// ---------------------------------------------------------------------------
// CP-02 (HU-01) Validación de los campos del login (verificarLogin)
// ---------------------------------------------------------------------------
it('CP-02 (+) con campos completos verificarLogin consulta la tabla usuarios en minúsculas', function () {
    $conn = Mockery::mock(mysqli::class);

    $conn->shouldReceive('prepare')
        ->withArgs(function (string $query) {
            return str_contains($query, 'FROM usuarios WHERE username = ?');
        })
        ->once()
        ->andThrow(new mysqli_sql_exception('consulta alcanzada'));

    expect(verificarLogin($conn, 'medico', 'medico'))->toBeFalse();
});

it('CP-02 (−) con usuario o contraseña vacíos verificarLogin retorna false sin consultar la BD', function () {
    $conn = Mockery::mock(mysqli::class);
    $conn->shouldNotReceive('prepare');

    expect(verificarLogin($conn, '', ''))->toBeFalse()
        ->and(verificarLogin($conn, 'admin', ''))->toBeFalse()
        ->and(verificarLogin($conn, '', 'admin'))->toBeFalse();
});

// ---------------------------------------------------------------------------
// CP-04 (HU-02) Bloqueo de privilegios según el rol (JEFE / TEC)
// ---------------------------------------------------------------------------
function postUsuarioNuevo(): array
{
    return [
        'save_usuario'    => '1',
        'id_usuario_edit' => '',
        'username_new'    => 'tecnico_nuevo',
        'password_new'    => 'Clave123',
        'rol_new'         => 'TEC',
    ];
}

it('CP-04 (+) el rol JEFE puede crear un usuario con contraseña hasheada', function () {
    $_SESSION = ['user' => 'admin', 'rol' => 'JEFE', 'id' => 1];
    $_POST = postUsuarioNuevo();

    $capturedHash = null;
    $stmt = Mockery::mock(mysqli_stmt::class);
    $stmt->shouldReceive('bind_param')
        ->once()
        ->andReturnUsing(function (...$args) use (&$capturedHash) {
            // En PHP 8 + Mockery, los argumentos variádicos por referencia de mysqli_stmt::bind_param pueden llegar aplanados o agrupados
            $flat = [];
            array_walk_recursive($args, static function ($v) use (&$flat) {
                $flat[] = $v;
            });
            $capturedHash = $flat[2] ?? null;
            return true;
        });
    $stmt->shouldReceive('execute')->once()->andReturn(true);
    $stmt->shouldReceive('close')->once()->andReturn(true);

    $conn = Mockery::mock(mysqli::class);
    $conn->shouldReceive('prepare')
        ->withArgs(fn (string $query) => str_contains($query, 'INSERT INTO usuarios'))
        ->once()
        ->andReturn($stmt);

    $resultado = procesarAcciones($conn);

    expect($resultado['type'])->toBe('success')
        ->and($resultado['msg'])->toBe('Usuario guardado exitosamente.')
        ->and($capturedHash)->not->toBe('Clave123')
        ->and(password_verify('Clave123', (string) $capturedHash))->toBeTrue();
});

it('CP-04 (−) el rol TEC no puede crear usuarios ni eliminar biopsias', function () {
    $_SESSION = ['user' => 'medico', 'rol' => 'TEC', 'id' => 2];

    $conn = Mockery::mock(mysqli::class);
    $conn->shouldNotReceive('prepare');
    $conn->shouldNotReceive('query');

    $_POST = postUsuarioNuevo();
    $crear = procesarAcciones($conn);

    $_POST = ['delete_biopsia' => '1', 'id_biopsia' => '1'];
    $eliminar = procesarAcciones($conn);

    expect($crear)->toBeNull()
        ->and($eliminar['type'])->toBe('danger')
        ->and($eliminar['msg'])->toBe('Error: No tienes permisos para eliminar.');
});

// ---------------------------------------------------------------------------
// CP-10 (HU-05) Manejo de excepción ante caída de la BD al guardar una biopsia
// ---------------------------------------------------------------------------
function postBiopsia(): array
{
    return [
        'save_biopsia'    => '1',
        'id_biopsia_edit' => '',
        'id_paciente'     => '1',
        'organo'          => 'Tiroides',
        'fecha_ingreso'   => '2026-07-01',
        'observaciones'   => '',
        'estado'          => 'Pendiente',
    ];
}

it('CP-10 (+) con la conexión operativa guarda la biopsia en la tabla biopsias y retorna success', function () {
    $_SESSION = ['user' => 'medico', 'rol' => 'TEC', 'id' => 2];
    $_POST = postBiopsia();

    $conn = Mockery::mock(mysqli::class);
    $conn->shouldReceive('prepare')
        ->withArgs(fn (string $query) => str_contains($query, 'INSERT INTO biopsias'))
        ->once()
        ->andReturn(stmtExitoso());

    $resultado = procesarAcciones($conn);

    expect($resultado['type'])->toBe('success')
        ->and($resultado['msg'])->toBe('Operación exitosa.');
});

it('CP-10 (−) si la BD falla al guardar, retorna danger con un mensaje controlado', function () {
    $_SESSION = ['user' => 'medico', 'rol' => 'TEC', 'id' => 2];
    $_POST = postBiopsia();

    $conn = Mockery::mock(mysqli::class);
    $conn->shouldReceive('prepare')
        ->andThrow(new mysqli_sql_exception('Conexión perdida'));

    $resultado = procesarAcciones($conn);

    expect($resultado['type'])->toBe('danger')
        ->and($resultado['msg'])->toBe('Error al procesar la biopsia. Verifique los datos.');
});

// ---------------------------------------------------------------------------
// Pruebas adicionales de utilidades refactorizadas (semáforo GES y RUT)
// ---------------------------------------------------------------------------
it('clasifica correctamente los 4 estados del semáforo GES', function () {
    expect(BiopsiaService::clasificarSemaforo(-3)['badge'])->toBe('danger')
        ->and(BiopsiaService::clasificarSemaforo(-3)['texto'])->toBe('VENCIDA (3 días)')
        ->and(BiopsiaService::clasificarSemaforo(3)['texto'])->toBe('PELIGRO')
        ->and(BiopsiaService::clasificarSemaforo(3)['textClass'])->toBe('orange')
        ->and(BiopsiaService::clasificarSemaforo(8)['texto'])->toBe('ALERTA')
        ->and(BiopsiaService::clasificarSemaforo(15)['badge'])->toBe('success')
        ->and(BiopsiaService::clasificarSemaforo(15)['texto'])->toBe('OK');
});

it('normaliza el RUT eliminando puntos, espacios y pasando la K a mayúscula', function () {
    expect(PacienteService::normalizarRut(' 20.900.008-k '))->toBe('20900008-K');
});
