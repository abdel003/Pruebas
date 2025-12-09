<?php

use PHPUnit\Framework\TestCase;

/**
 * Pruebas automatizadas del Caso de Uso: Realizar Pedido
 * Contiene pruebas de Valor Límite, Tabla de Decisión, Combinación
 * y validaciones necesarias para el proceso de compra.
 */
class RealizarPedidoTest extends TestCase
{
    private $pedido;
    private $inventario;
    private $carrito;

    protected function setUp(): void
    {
        // Simulación del inventario inicial
        $this->inventario = [
            'Laptop' => ['stock' => 10, 'precio' => 799.99],
            'Mouse' => ['stock' => 25, 'precio' => 19.99],
            'Teclado' => ['stock' => 15, 'precio' => 49.99],
            'Audífonos' => ['stock' => 10, 'precio' => 89.99],
            'Monitor' => ['stock' => 8, 'precio' => 299.99],
            'Webcam' => ['stock' => 12, 'precio' => 59.99],
            'Tablet' => ['stock' => 5, 'precio' => 399.99],
            'Smartphone' => ['stock' => 20, 'precio' => 699.99]
        ];
        
        $this->carrito = [];
        $this->pedido = null;
    }

    // ============================================================
    //              PRUEBAS DE VALOR LÍMITE
    // ============================================================

    /**
     * Verifica que se acepte la cantidad mínima válida (1)
     */
    #[Test]
    public function testCantidadMinimaValida()
    {
        $resultado = $this->agregarAlCarrito('Laptop', 1);
        $this->assertTrue($resultado['exito']);
        $this->assertEquals(1, $this->carrito['Laptop']['cantidad']);
    }

    /**
     * Verifica que se rechace una cantidad bajo el límite (0)
     */
    #[Test]
    public function testCantidadBajoLimite()
    {
        $resultado = $this->agregarAlCarrito('Laptop', 0);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Verifica que se acepte la cantidad máxima permitida por stock
     */
    #[Test]
    public function testCantidadMaximaPermitida()
    {
        $resultado = $this->agregarAlCarrito('Laptop', 10);
        $this->assertTrue($resultado['exito']);
    }

    /**
     * Verifica que se rechace una cantidad que excede el stock
     */
    #[Test]
    public function testCantidadSobreLimite()
    {
        $resultado = $this->agregarAlCarrito('Laptop', 11);
        $this->assertFalse($resultado['exito']);
    }


    // ============================================================
    //                     TABLA DE DECISIÓN
    // ============================================================

    /**
     * Stock disponible + Carrito válido = pedido generado
     */
    #[Test]
    public function testStockDisponibleCarritoValido()
    {
        $this->agregarAlCarrito('Laptop', 1);
        $resultado = $this->generarPedido();
        $this->assertTrue($resultado['exito']);
    }

    /**
     * Stock NO disponible + Carrito válido = error por falta de stock
     */
    #[Test]
    public function testStockNoDisponibleCarritoValido()
    {
        $this->inventario['Laptop']['stock'] = 0;
        $resultado = $this->agregarAlCarrito('Laptop', 1);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Stock disponible + carrito vacío = error de carrito vacío
     */
    #[Test]
    public function testStockDisponibleCarritoVacio()
    {
        $resultado = $this->generarPedido();
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Stock NO disponible + carrito vacío = no permite agregar
     */
    #[Test]
    public function testStockNoDisponibleCarritoVacio()
    {
        $this->inventario['Laptop']['stock'] = 0;
        $resultado = $this->agregarAlCarrito('Laptop', 1);
        $this->assertFalse($resultado['exito']);
    }


    // ============================================================
    //                   PRUEBAS DE COMBINACIÓN
    // ============================================================

    /**
     * Combinación válida: Laptop con cantidad 1
     */
    #[Test]
    public function testCombinacionLaptopCantidad1()
    {
        $resultado = $this->agregarAlCarrito('Laptop', 1);
        $this->assertTrue($resultado['exito']);
    }

    /**
     * Combinación inválida: Laptop con cantidad 0
     */
    #[Test]
    public function testCombinacionLaptopCantidad0()
    {
        $resultado = $this->agregarAlCarrito('Laptop', 0);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Combinación inválida: Audífonos con cantidad que excede el stock
     */
    #[Test]
    public function testCombinacionAudifonosExcedeStock()
    {
        $resultado = $this->agregarAlCarrito('Audífonos', 15);
        $this->assertFalse($resultado['exito']);
    }


    // ============================================================
    //           PRUEBAS DE VALIDACIÓN DE CANTIDAD
    // ============================================================

    /**
     * Cantidad negativa no permitida
     */
    #[Test]
    public function testCantidadNegativa()
    {
        $resultado = $this->agregarAlCarrito('Mouse', -5);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Cantidad decimal no permitida
     */
    #[Test]
    public function testCantidadDecimal()
    {
        $resultado = $this->agregarAlCarrito('Mouse', 2.5);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Cantidad extremadamente grande no permitida
     */
    #[Test]
    public function testCantidadMuyGrande()
    {
        $resultado = $this->agregarAlCarrito('Mouse', 1000);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * String numérico válido debe aceptarse como cantidad
     */
    #[Test]
    public function testCantidadStringNumerico()
    {
        $resultado = $this->agregarAlCarrito('Mouse', "5");
        $this->assertTrue($resultado['exito']);
    }

    /**
     * String no numérico debe rechazarse
     */
    #[Test]
    public function testCantidadStringNoNumerico()
    {
        $resultado = $this->agregarAlCarrito('Mouse', "abc");
        $this->assertFalse($resultado['exito']);
    }


    // ============================================================
    //               PRUEBAS CON MÚLTIPLES PRODUCTOS
    // ============================================================

    /**
     * Verifica agregar varios productos diferentes al carrito
     */
    #[Test]
    public function testMultiplesProductosDiferentes()
    {
        $this->agregarAlCarrito('Laptop', 1);
        $this->agregarAlCarrito('Mouse', 2);
        $this->assertCount(2, $this->carrito);
    }

    /**
     * Verifica que un producto sumado dos veces acumula cantidad
     */
    #[Test]
    public function testMismoProductoDobleAgregado()
    {
        $this->agregarAlCarrito('Mouse', 2);
        $this->agregarAlCarrito('Mouse', 3);
        $this->assertEquals(5, $this->carrito['Mouse']['cantidad']);
    }

    /**
     * Carrito con todos los productos disponibles
     */
    #[Test]
    public function testCarritoConTodosLosProductos()
    {
        foreach ($this->inventario as $producto => $datos) {
            $this->agregarAlCarrito($producto, 1);
        }
        $this->assertCount(8, $this->carrito);
    }

    /**
     * Verificar la eliminación correcta de un producto del carrito
     */
    #[Test]
    public function testEliminarProductoDelCarrito()
    {
        $this->agregarAlCarrito('Laptop', 1);
        $this->eliminarDelCarrito('Laptop');
        $this->assertArrayNotHasKey('Laptop', $this->carrito);
    }

    /**
     * Verifica la actualización de cantidad de un producto
     */
    #[Test]
    public function testActualizarCantidadEnCarrito()
    {
        $this->agregarAlCarrito('Mouse', 2);
        $resultado = $this->actualizarCantidad('Mouse', 5);
        $this->assertTrue($resultado['exito']);
    }


    // ============================================================
    //              PRUEBAS DE CÁLCULO DE TOTALES
    // ============================================================

    /**
     * Verifica que el subtotal se calcule correctamente
     */
    #[Test]
    public function testCalcularSubtotal()
    {
        $this->agregarAlCarrito('Mouse', 2);
        $this->assertEquals(39.98, $this->calcularSubtotal());
    }

    /**
     * Verifica el cálculo del impuesto ITBMS (7%)
     */
    #[Test]
    public function testCalcularImpuesto()
    {
        $this->agregarAlCarrito('Mouse', 2);
        $this->assertEquals(2.80, $this->calcularImpuesto());
    }

    /**
     * Verifica el total final (subtotal + impuesto)
     */
    #[Test]
    public function testCalcularTotalConImpuesto()
    {
        $this->agregarAlCarrito('Mouse', 2);
        $this->assertEquals(42.78, $this->calcularTotal());
    }

    /**
     * Verifica totales con múltiples productos
     */
    #[Test]
    public function testTotalMultiplesProductos()
    {
        $this->agregarAlCarrito('Laptop', 1);
        $this->agregarAlCarrito('Mouse', 2);
        $subtotal = $this->calcularSubtotal();
        $this->assertGreaterThan(0, $subtotal);
    }

    /**
     * Carrito vacío debe tener total 0
     */
    #[Test]
    public function testTotalCarritoVacioCero()
    {
        $this->assertEquals(0, $this->calcularTotal());
    }


    // ============================================================
    //              VALIDACIÓN DE PRODUCTOS
    // ============================================================

    /**
     * Verifica producto inexistente
     */
    #[Test]
    public function testProductoInexistente()
    {
        $resultado = $this->agregarAlCarrito('ProductoFalso', 1);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Verifica nombre vacío de producto
     */
    #[Test]
    public function testProductoNombreVacio()
    {
        $resultado = $this->agregarAlCarrito('', 1);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Verifica nombre null
     */
    #[Test]
    public function testProductoNombreNull()
    {
        $resultado = $this->agregarAlCarrito(null, 1);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Verifica sensibilidad a mayúsculas (case-sensitive)
     */
    #[Test]
    public function testProductoCaseSensitive()
    {
        $resultado = $this->agregarAlCarrito('laptop', 1);
        $this->assertFalse($resultado['exito']);
    }

    /**
     * Verifica disponibilidad de stock
     */
    #[Test]
    public function testVerificarDisponibilidadStock()
    {
        $this->assertTrue($this->verificarStock('Monitor', 5));
        $this->assertFalse($this->verificarStock('Monitor', 50));
    }


    // ============================================================
    //           GENERACIÓN DE PEDIDOS (Validación completa)
    // ============================================================

    /**
     * Verifica que cada pedido tenga un ID único
     */
    #[Test]
    public function testGenerarPedidoConIDUnico()
    {
        $this->agregarAlCarrito('Laptop', 1);
        $p1 = $this->generarPedido();

        $this->agregarAlCarrito('Mouse', 1);
        $p2 = $this->generarPedido();

        $this->assertNotEquals($p1['pedido_id'], $p2['pedido_id']);
    }

    /**
     * Verifica que el pedido incluya fecha y hora
     */
    #[Test]
    public function testPedidoIncluyeFechaHora()
    {
        $this->agregarAlCarrito('Laptop', 1);
        $p = $this->generarPedido();

        $this->assertArrayHasKey('fecha', $p);
    }

    /**
     * Verifica que el resumen del pedido esté completo
     */
    #[Test]
    public function testPedidoContieneResumen()
    {
        $this->agregarAlCarrito('Laptop', 1);
        $p = $this->generarPedido();

        $this->assertArrayHasKey('subtotal', $p);
        $this->assertArrayHasKey('impuesto', $p);
        $this->assertArrayHasKey('total', $p);
    }

    /**
     * Verifica que el carrito se vacíe después del pedido
     */
    #[Test]
    public function testLimpiarCarritoDespuesPedido()
    {
        $this->agregarAlCarrito('Laptop', 1);
        $p = $this->generarPedido();

        $this->assertEmpty($this->carrito);
    }

    /**
     * Verifica que el inventario se reduzca correctamente
     */
    #[Test]
    public function testReducirInventarioDespuesPedido()
    {
        $stockInicial = $this->inventario['Laptop']['stock'];
        $this->agregarAlCarrito('Laptop', 2);
        $this->generarPedido();

        $this->assertEquals($stockInicial - 2, $this->inventario['Laptop']['stock']);
    }


    // ============================================================
    //        INTEGRACIÓN Y MANEJO DE CASOS ESPECIALES
    // ============================================================

    /**
     * Pedido con stock mínimo disponible
     */
    #[Test]
    public function testPedidoConStockMinimo()
    {
        $this->inventario['Tablet']['stock'] = 1;
        $this->agregarAlCarrito('Tablet', 1);
        $p = $this->generarPedido();

        $this->assertTrue($p['exito']);
    }

    /**
     * Intentar agregar más cantidad después de agotar stock
     */
    #[Test]
    public function testAgregarDespuesAgotarStock()
    {
        $this->inventario['Tablet']['stock'] = 2;

        $this->agregarAlCarrito('Tablet', 2);
        $resultado = $this->agregarAlCarrito('Tablet', 1);

        $this->assertFalse($resultado['exito']);
    }

    /**
     * Verifica el cálculo del precio unitario y subtotal
     */
    #[Test]
    public function testValidarPrecioUnitarioEnCarrito()
    {
        $this->agregarAlCarrito('Laptop', 2);

        $this->assertEquals(799.99, $this->carrito['Laptop']['precio_unitario']);
    }

    /**
     * Verifica que el carrito conserve productos entre operaciones
     */
    #[Test]
    public function testCarritoPersiste()
    {
        $this->agregarAlCarrito('Mouse', 1);
        $this->agregarAlCarrito('Teclado', 1);

        $this->assertCount(2, $this->carrito);
    }

    /**
     * Simula un error de conexión
     */
    #[Test]
    public function testManejoErrorConexion()
    {
        $this->simularErrorConexion = true;

        $res = $this->agregarAlCarrito('Laptop', 1);

        $this->assertFalse($res['exito']);
    }


    // ============================================================
    //                 MÉTODOS AUXILIARES
    // ============================================================

    private $simularErrorConexion = false;

    private function agregarAlCarrito(string $producto = null, $cantidad = null): array
    {
        if ($this->simularErrorConexion) {
            return ['exito' => false, 'error' => 'error de conexión'];
        }

        if (empty($producto) || !isset($this->inventario[$producto])) {
            return ['exito' => false, 'error' => 'producto no existe'];
        }

        if (!is_numeric($cantidad) || $cantidad <= 0 || $cantidad != floor($cantidad)) {
            return ['exito' => false, 'error' => 'cantidad inválida'];
        }

        $cantidad = (int)$cantidad;

        if (isset($this->carrito[$producto])) {
            $cantidadTotal = $this->carrito[$producto]['cantidad'] + $cantidad;
        } else {
            $cantidadTotal = $cantidad;
        }

        if ($cantidadTotal > $this->inventario[$producto]['stock']) {
            return ['exito' => false, 'error' => 'excede stock disponible'];
        }

        if (isset($this->carrito[$producto])) {
            $this->carrito[$producto]['cantidad'] = $cantidadTotal;
            $this->carrito[$producto]['subtotal'] =
                $cantidadTotal * $this->inventario[$producto]['precio'];
        } else {
            $this->carrito[$producto] = [
                'cantidad' => $cantidad,
                'precio_unitario' => $this->inventario[$producto]['precio'],
                'subtotal' => $cantidad * $this->inventario[$producto]['precio']
            ];
        }

        return ['exito' => true];
    }

    private function eliminarDelCarrito(string $producto): array
    {
        if (isset($this->carrito[$producto])) {
            unset($this->carrito[$producto]);
            return ['exito' => true];
        }
        return ['exito' => false];
    }

    private function actualizarCantidad(string $producto, int $nuevaCantidad): array
    {
        if (!isset($this->carrito[$producto])) {
            return ['exito' => false];
        }

        if ($nuevaCantidad <= 0 || $nuevaCantidad > $this->inventario[$producto]['stock']) {
            return ['exito' => false];
        }

        $this->carrito[$producto]['cantidad'] = $nuevaCantidad;
        $this->carrito[$producto]['subtotal'] =
            $nuevaCantidad * $this->carrito[$producto]['precio_unitario'];

        return ['exito' => true];
    }

    private function calcularSubtotal(): float
    {
        return array_sum(array_column($this->carrito, 'subtotal'));
    }

    private function calcularImpuesto(): float
    {
        return round($this->calcularSubtotal() * 0.07, 2);
    }

    private function calcularTotal(): float
    {
        return round($this->calcularSubtotal() + $this->calcularImpuesto(), 2);
    }

    private function verificarStock(string $producto, int $cantidad): bool
    {
        return isset($this->inventario[$producto])
            && $this->inventario[$producto]['stock'] >= $cantidad;
    }

    private function generarPedido(): array
    {
        if (empty($this->carrito)) {
            return ['exito' => false, 'error' => 'carrito vacío'];
        }

        $pedido = [
            'exito' => true,
            'pedido_id' => uniqid('PEDIDO-'),
            'fecha' => date('Y-m-d H:i:s'),
            'productos' => $this->carrito,
            'subtotal' => $this->calcularSubtotal(),
            'impuesto' => $this->calcularImpuesto(),
            'total' => $this->calcularTotal(),
        ];

        foreach ($this->carrito as $p => $datos) {
            $this->inventario[$p]['stock'] -= $datos['cantidad'];
        }

        $this->carrito = [];
        return $pedido;
    }
}
