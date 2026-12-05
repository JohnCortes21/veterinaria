<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();

$guias = [
  ['Primeros pasos', 'bi-rocket-takeoff-fill', '#2dd4bf,#0d9488', [
    ['Configure su empresa', 'Vaya a <b>Configuración empresa</b>: nombre, RUC, dirección, logo, moneda, separadores de decimales y miles, impuesto y prefijo de ventas. El logo aparece en el menú, el login y los tickets.'],
    ['Cree sus usuarios', 'En <b>Administración → Usuarios</b> registre al personal con su rol: <i>Veterinario</i> (clínica), <i>Recepción</i> (citas, clientes, ventas, inventario), <i>Cajero</i> (ventas y caja) o <i>Auxiliar</i> (agenda, clientes y datos básicos de mascotas; sin acceso a fichas clínicas). Si alguien deja la clínica, desactive su usuario para conservar el historial. Solo el administrador ve Usuarios, Configuración, Auditoría y Copia de seguridad.'],
    ['Cargue su catálogo', 'Registre <b>Categorías</b> y luego <b>Productos y servicios</b> (consulta, vacuna, baño, etc.). Los servicios no manejan stock.'],
  ]],
  ['Atención clínica', 'bi-heart-pulse-fill', '#fb923c,#ea580c', [
    ['Registrar cliente y mascota', 'Primero el <b>cliente</b> (propietario) y luego sus <b>mascotas</b>, con foto opcional. Desde la ficha del cliente puede ver su estado de cuenta y sus mascotas.'],
    ['Citas y calendario', 'Cree citas en <b>Citas</b> o haciendo clic en un día del <b>Calendario</b>. Cambie su estado con los botones rápidos (Confirmada, Atendida, Cancelada, No asistió) y avise por WhatsApp.'],
    ['Consulta, receta y cartilla', 'Registre la <b>consulta</b> con diagnóstico y tratamiento; desde ahí imprima la <b>receta</b>. Las vacunas se ven en la <b>cartilla de vacunación</b> imprimible de la ficha de la mascota.'],
    ['Recordatorios', 'En <b>Recordatorios</b> verá vacunas, desparasitaciones, controles y citas próximas. El botón de WhatsApp abre el mensaje ya redactado (plantilla editable).'],
  ]],
  ['Ventas y caja', 'bi-cart-check-fill', '#4ade80,#15803d', [
    ['Punto de venta', 'Agregue productos o servicios, elija cliente (opcional) y método de pago, y cobre para emitir el ticket. El stock se descuenta automáticamente.'],
    ['Venta a crédito', 'Elija «Crédito (por cobrar)» en el método de pago (requiere cliente). Luego registre los abonos en <b>Cuentas por cobrar</b>.'],
    ['Anular una venta', 'Solo el administrador, desde <b>Ventas</b>. El stock se devuelve. Una venta a crédito con abonos no se puede anular.'],
    ['Cierre de caja y gastos', 'Registre los egresos en <b>Gastos</b>. El <b>Cierre de caja</b> resume ingresos (incluye cobranzas), egresos y efectivo del día, y se puede imprimir.'],
  ]],
  ['CRM y fidelización', 'bi-bullseye', '#f472b6,#be185d', [
    ['Segmentos automáticos', 'Cada cliente se clasifica solo (VIP, Frecuente, Regular, Nuevo, En riesgo, Inactivo) según sus compras. El administrador ajusta los parámetros con el engranaje del <b>Panel CRM</b>.'],
    ['Satisfacción (NPS)', 'Registre en <b>Satisfacción (NPS)</b> la nota de 0 a 10 que da cada cliente. El NPS de los últimos 90 días y los detractores (0-6) aparecen arriba para contactarlos y mejorar.'],
    ['Planes y membresías', 'Cree planes anuales en <b>Planes de salud</b> (precio, duración, % de descuento, beneficios) y afilie pacientes en <b>Membresías</b>: el vencimiento y el monto se completan solos desde el plan. Las que vencen en 30 días se marcan «Por vencer» para renovarlas.'],
    ['Pipeline de oportunidades', 'En <b>Oportunidades</b> registre planes, cirugías o membresías y arrastre la tarjeta entre etapas (Nuevo → Contactado → Propuesta → Negociación → Ganado/Perdido). Doble clic o el lápiz para editar.'],
    ['Seguimientos', 'Registre cada llamada, mensaje o visita y programe la <b>próxima acción</b>. Las tareas de hoy y vencidas aparecen en la campana y en <b>Seguimientos</b>.'],
    ['Campañas por WhatsApp', 'En <b>Segmentos y campañas</b> elija un segmento, personalice el mensaje y use el botón WhatsApp por cliente; el contacto queda registrado en su historial. También puede exportar el segmento a CSV.'],
  ]],
  ['Inteligencia artificial (solo administrador)', 'bi-stars', '#6366f1,#14b8a6', [
    ['Activar la IA gratis', 'Entre a <b>Asistente IA</b> → «Activar»: cree una clave gratuita en aistudio.google.com/apikey, péguela y pulse Activar. También puede usar Groq, OpenRouter u Ollama (local) desde «Configurar IA». La clave se guarda cifrada.'],
    ['Asistente de reportes', 'Escriba una pregunta como «ventas por día de los últimos 30 días» o «vacunas vencidas». Obtendrá tabla, gráfico, resumen, el SQL usado y exportación a CSV. Marque con ⭐ sus reportes favoritos y haga preguntas de seguimiento («ahora solo de gatos»).'],
    ['Chat IA', 'La burbuja flotante (abajo a la derecha) responde en cualquier pantalla sobre ventas, clientes, mascotas, citas, stock o cómo usar el sistema. No puede modificar datos.'],
    ['Seguridad', 'La IA solo ve vistas de lectura (v_ia_*), nunca las tablas reales ni usuarios; cada consulta se valida, se ejecuta en modo solo lectura, con tiempo máximo y 500 filas como límite.'],
  ]],
  ['Inventario', 'bi-clipboard-data-fill', '#818cf8,#4338ca', [
    ['Compras', 'Al registrar una <b>compra</b> el stock aumenta y se actualiza el precio de compra.'],
    ['Ajustes y kardex', 'En <b>Inventario y kardex</b> haga el conteo físico con el botón de ajuste. El kardex muestra cada entrada y salida con su usuario.'],
    ['Reportes imprimibles', 'En <b>Reportes</b> use «Imprimir / PDF» y «Otros reportes»: ventas del período, inventario valorizado, productos por vencer, cuentas por cobrar y vacunas pendientes. Se abren con su logo y datos de empresa; use Imprimir y elija «Guardar como PDF».'],
    ['Lotes y vencimientos', 'En <b>Lotes y vencimientos</b> registre cada lote con su fecha y cantidad. Al vender, el sistema descuenta primero el lote que vence antes (FEFO) y actualiza el vencimiento del producto, que alimenta las alertas. Los lotes detallan el stock existente; no lo suman. Si al registrar una <b>Compra</b> indica lote y vencimiento, el lote se crea solo.'],
    ['Vencimientos y stock bajo', 'Defina fecha de vencimiento y stock mínimo en cada producto; la campana y el dashboard le avisarán.'],
  ]],
  ['Seguridad y respaldo', 'bi-shield-check', '#fb7185,#be123c', [
    ['Copia de seguridad', 'En <b>Copia de seguridad</b> genere y descargue copias. Haga una copia diaria y guárdela fuera de la computadora (USB o nube).'],
    ['Restaurar y resetear', 'Restaurar reemplaza todos los datos por los de la copia (se hace antes una copia automática). Resetear deja el sistema limpio para una empresa nueva y pide su contraseña.'],
    ['Auditoría', 'El administrador puede ver en <b>Auditoría</b> quién creó, editó, eliminó, anuló o cobró algo y cuándo.'],
  ]],
];
$pageTitle = 'Ayuda y guía rápida';
$pageSubtitle = 'Cómo sacar el máximo provecho del sistema';
include __DIR__ . '/includes/header.php';
?>
<div class="mod-hero" style="--a:#60a5fa;--b:#4f46e5"><div class="mh-ico"><i class="bi bi-question-circle-fill"></i></div>
  <div class="mh-txt"><h2>Guía rápida de <?= e(setting('empresa_nombre', APP_NAME)) ?></h2><p>Flujos de trabajo recomendados para el día a día de la clínica. Versión del sistema: <?= e(APP_VERSION) ?></p></div></div>

<div class="row g-3">
<?php foreach ($guias as $gi => [$titulo, $ico, $grad, $items]): [$ca, $cb] = explode(',', $grad); ?>
  <div class="col-lg-6"><div class="vc-card p-3 h-100">
    <div class="d-flex align-items-center gap-2 mb-2"><span class="sr-ico" style="background:linear-gradient(135deg,<?= $ca ?>,<?= $cb ?>)"><i class="bi <?= $ico ?>"></i></span><h5 class="fw-bold mb-0"><?= e($titulo) ?></h5></div>
    <div class="accordion accordion-flush" id="ac<?= $gi ?>">
    <?php foreach ($items as $ii => [$t, $txt]): $id = "a{$gi}_{$ii}"; ?>
      <div class="accordion-item bg-transparent"><h2 class="accordion-header"><button class="accordion-button collapsed bg-transparent fw-bold shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $id ?>"><?= e($t) ?></button></h2>
        <div id="<?= $id ?>" class="accordion-collapse collapse" data-bs-parent="#ac<?= $gi ?>"><div class="accordion-body small text-secondary pt-0"><?= $txt ?></div></div></div>
    <?php endforeach; ?>
    </div>
  </div></div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
