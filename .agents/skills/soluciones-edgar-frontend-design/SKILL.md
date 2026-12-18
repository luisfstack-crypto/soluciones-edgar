---
name: soluciones-edgar-frontend-design
description: Diseña y modifica interfaces del sistema Soluciones Edgar (edgar-solutions, plataforma de servicios e integración DocMX construida en Laravel 11 + Filament 3 + Livewire + Alpine.js). Úsala siempre que se cree o cambie un recurso de Filament, widget, modal, tabla, formulario, login, footer, banner, pantalla de recargas/precios, vista pública, PDF o correo de Brevo, aunque el usuario no mencione "diseño". Cubre móvil, tablet y escritorio, modo claro y oscuro, y la identidad visual real de la marca.
license: Apache-2.0
metadata:
  adapted-from: pos-frontend-design / gemini-frontend-design (Apache-2.0)
  version: "1.0.0"
---

# Diseño frontend para Soluciones Edgar

Esta es una herramienta operativa de gestión de servicios y procesamiento de documentos, no un sitio de marketing. Prioriza velocidad de operación, claridad de precios/saldos, estados comprensibles y confianza visual en cada acción. La identidad visual ya existe: respétala y extiéndela, no la reinventes.

## 1. Respetar el stack existente y la base de datos (prioridad máxima)

- El frontend es **Laravel 11 + Filament 3 (Livewire + Alpine.js + Tailwind CSS nativo de Filament)** junto con vistas Blade personalizadas para componentes puntuales, PDFs y correos de **Brevo**. **No introducir Bootstrap, React, Vue ni librerías frontend externas.**
- Íconos con **Heroicons** nativos de Filament o SVG inline limpios. **Cero emojis Unicode** en vistas, botones, badges, correos o PDFs.
- Reutilizar primero los componentes, colores semánticos (`primary`, `gray`, `success`, `warning`, `danger`, `info`), `renderHook` y tokens/variables ya configurados en el panel de Filament y en el tema del repositorio. En `DashboardPanelProvider`, `primary` es `Color::Sky`; en `AdminPanelProvider`, `primary` es `Color::Indigo`. Son esquemas de color de Filament distintos por panel: no asumir un único tono `primary` ni tratarlos como códigos hex oficiales de marca. **Nunca** hardcodear colores hex arbitrarios en vistas nuevas; consultar primero la paleta real definida en los panel providers y CSS del proyecto.
- Si se requiere CSS personalizado fuera de las utilidades nativas de Filament/Tailwind, usar clases con prefijo `se-` **sin `!important` masivos**.
- Toda pantalla y componente debe funcionar de forma limpia en **modo claro y modo oscuro** (`dark:*` de Tailwind/Filament), verificando ambos antes de entregar.
- Mantener intactos los hooks de Filament/Livewire (`wire:model`, `wire:click`, `wire:loading`), `name="..."`, CSRF, policies, roles y permisos. Los avisos globales viven en `banners.blade.php` (carrusel Alpine de `44px` + modal compartido con hash de sesión), sin reintroducir modales de relleno en `DashboardPanelProvider`.
- **Cero cambios de base de datos en tareas de UI:** no crear ni correr migraciones, seeders ni borrar registros. Nunca exponer ni mezclar pedidos, saldos o historial entre distintos usuarios/clientes.

## 2. Tipografía, números y privacidad de precios

- Máximo **2 familias tipográficas**: la fuente de interfaz configurada en el panel y una monoespaciada (`font-mono`) para folios, IDs de órdenes DocMX, importes, saldos y bonos. `AdminPanelProvider` configura **Poppins**; `tailwind.config.js` configura **Figtree** como `sans`. `DashboardPanelProvider` no fija una fuente mediante `->font()`, así que no asumir que comparte Poppins: respetar la fuente efectiva del panel al modificarlo.
- Todo importe en **MXN** con formato `es-MX`, alineado a la derecha y con `tabular-nums`.
- Cantidades enteras limpias (sin ceros decimales innecesarios como `.0000`); conservar decimales solo cuando aporten valor real.
- Escala máxima de **5 tamaños de cuerpo**, diferenciando jerarquía con peso y color antes que con tamaños nuevos.
- Tamaños mínimos: **13px** en pantallas operativas, formularios, recargas y pedidos; **12px** como piso absoluto en tablas densas o reportes. Nunca `10–11px` para etiquetas, estados o importes legibles.
- Texto de interfaz en *sentence case*; mayúsculas solo en encabezados cortos de tabla o siglas (`MXN`, `ID`, `PDF`, `API`).
- **Discreción en tarifas y bonos:** en vistas visibles al cliente final, mostrar etiquetas discretas como `"Precio especial"` cuando aplique un tier preferencial (`Revendedor` / `Mayorista` / personalizado). Nunca exponer al cliente porcentajes internos de descuento, costos base de **DocMX**, pisos de costo ni márgenes. Mostrar el saldo de `bono_promocion` claramente diferenciado del saldo real recargado.

## 3. Responsive: móvil, tablet y escritorio

Probar y verificar siempre en estos cuatro viewports: `390x844`, `768x1024`, `1024x768`, `1280x800`.

| Contexto | Layout |
|---|---|
| Móvil (`<768px`) | Una columna. Sidebar colapsable de Filament. Acciones principales cómodas para el pulgar. Sin desbordamiento horizontal. |
| Tablet (`768-1279px`) | Rejillas limpias de 2 columnas donde aporte claridad. Prioridad horizontal sin depender de hover. |
| Escritorio (`>=1280px`) | Aprovechamiento equilibrado de ancho máximo en tablas, formularios de pedido, paneles y modales. |

- Objetivos táctiles **mínimo 48x48px** en acciones principales (enviar pedido, confirmar recarga, iniciar sesión, acciones críticas) y **mínimo 40px** en controles secundarios en móvil/tablet.
- Envolver efectos hover (`translateY`, elevaciones, cambios bruscos) en `@media (hover: hover)` para evitar estados pegados en pantallas táctiles.
- Tablas anchas dentro de contenedor con `overflow-x: auto` (nunca scroll horizontal de toda la página). En móvil, priorizar columnas esenciales o distribución en tarjeta/apilada cuando haya más de 4 columnas.
- Encabezados, logotipos (vía `renderHook`) y nombres largos deben adaptarse con limpieza (`flex-wrap` o salto a 2 líneas controlado), sin recortarse abruptamente ni quedar ocultos bajo barras fijas (`sticky`/`fixed`).

## 4. Flujos críticos de operación

- Flujos con el mínimo de pasos posibles, foco inicial claro y etiquetas directas en formularios.
- **Anti doble envío:** en envíos de órdenes, recargas, promociones, guardado de tarifas, sincronización manual DocMX y disparo de correos, deshabilitar el botón y mostrar estado de carga (`wire:loading` / `disabled`) hasta recibir respuesta del servidor.
- **Estados explícitos con texto + ícono** (nunca solo color): disponible / no disponible (con overlays y tarjetas adaptados a claro y oscuro), pendiente, en proceso, completado, rechazado, error de sincronización.
- Acciones destructivas o sensibles (cancelar pedido, eliminar, ajustar saldos, desactivar servicios o promociones) requieren **modal de confirmación** explícita y motivo cuando corresponda.
- Traducir errores de **DocMX**, **Brevo** o validaciones de piso de costo/promociones no acumulables a mensajes claros en español; nunca mostrar excepciones crudas, códigos internos sin contexto ni stack traces.
- Mantener los avisos de `banners.blade.php` compactos (`44px` en barra/carrusel) para que nunca empujen el contenido principal fuera de la primera pantalla.

## 5. Densidad de información y estados completos

- Avisos o alertas con listas largas nunca se despliegan completos: mostrar **conteo + 3 elementos + "Ver todos"** (modal o vista dedicada).
- Gráficas con eje Y iniciando en `0` cuando los valores no sean negativos y estado vacío explícito (`"Sin movimientos en este periodo"`), nunca una línea plana.
- Toda tabla, widget, modal, lista y gráfica debe contemplar estados de **carga** (skeleton/spinner), **vacío** y **error**.
- Badges solo para comunicar **estado** o **disponibilidad** (nunca decorativos), con altura uniforme y agrupación limpia en `flex-wrap`.
- Botones de acción en filas de tabla con altura, padding e íconos alineados de forma uniforme (sin apilarse de manera irregular).
- Para filtros, modos o periodos, usar pestañas, *segmented controls* o `<select>`, no filas sueltas de botones.

## 6. Color, contraste, marca y movimiento

- Contraste **WCAG AA (`>= 4.5:1`)** comprobado tanto en tema claro como en tema oscuro.
- Usar el color primario/acento real de Soluciones Edgar sin sacrificar legibilidad en texto pequeño; en modo oscuro utilizar variantes más claras para enlaces y acentos.
- El texto *muted* es solo para ayudas secundarias, nunca para importes, estados u órdenes operativas.
- **Identidad real:** usar siempre el logotipo y favicon oficial de Soluciones Edgar (persistente en volumen de Railway o en `public/`), nunca monogramas ni íconos genéricos en login, panel, footer, PDFs o pestaña del navegador.
- Transiciones de `140–240ms` con propiedades explícitas (`transform`, `opacity`, `background-color`, `border-color`); **nunca `transition: all`**.
- Respetar `@media (prefers-reduced-motion: reduce)` y evitar animaciones decorativas que retrasen tareas operativas.

## 7. PDFs, impresión y correos de Brevo

- **PDFs e impresión:** fondo blanco puro y tinta oscura de alto contraste (sin fugas de modo oscuro), márgenes seguros y `page-break-inside: avoid` en bloques de totales. Incrustar el logotipo de forma segura (por ejemplo, data URI base64 si está disponible localmente) con fallback limpio al nombre de la empresa.
- **Correos transaccionales (Brevo):** maquetar con tablas HTML compatibles con Gmail/Outlook (`max-width: 600px`) y estilos **en línea** (no depender de clases Tailwind externas), identidad visual consistente con Soluciones Edgar, resumen claro de folio/estado/importes y botón CTA de alto contraste.

## 8. Evitar

- Heros promocionales vacíos, textos de relleno, métricas inventadas, etiquetas `"LIVE"` falsas o imágenes decorativas generadas.
- Datos de ejemplo que parezcan reales en vistas productivas; renderizar siempre datos del backend.
- Parches mínimos de pocas líneas cuando se solicite un rediseño estructural completo (login, portada, dashboard, formularios).
- Sobrescrituras con `!important`, clases Bootstrap copiadas de otros proyectos o exposición accidental de tarifas internas/costos DocMX.

## 9. Idioma y commits

- **Inglés:** código PHP/Blade/JS, nombres de clases CSS (`se-*`), identificadores, comentarios técnicos y mensajes de commit semánticos (ej. `style(ui): refine service availability cards for dark mode`).
- **Español:** textos visibles de interfaz, validaciones, correos, PDFs, mensajes al usuario y resúmenes finales.

## 10. Lista de verificación antes de terminar

- [ ] Usa Filament 3 + Livewire + Alpine.js + Tailwind nativo y la paleta real del panel (sin hex arbitrarios, sin Bootstrap, sin `!important` nuevos).
- [ ] Funciona y tiene contraste WCAG AA (`>= 4.5:1`) en modo claro y modo oscuro.
- [ ] Probado con capturas reales en `390x844`, `768x1024`, `1024x768` y `1280x800`, sin scroll horizontal de página ni texto/logotipo cortado.
- [ ] Objetivos táctiles `>= 48px` en acciones principales (`>= 40px` secundarias); hover bajo `@media (hover: hover)`.
- [ ] Texto `>= 13px` en operación (`>= 12px` en reportes); importes en `font-mono` / `tabular-nums` formato `es-MX`; cantidades enteras sin `.0000`.
- [ ] Precios especiales discretos (`"Precio especial"`) sin filtrar costos DocMX ni descuentos internos; `bono_promocion` separado del saldo principal.
- [ ] Botones protegidos contra doble envío (`wire:loading` / `disabled`); estados explícitos con texto + ícono.
- [ ] Estados vacío, carga y error presentes; `banners.blade.php` compacto sin empujar el contenido; avisos largos resumidos.
- [ ] Logo y favicon reales de Soluciones Edgar presentes en todas las vistas, PDFs y correos Brevo.
- [ ] PDFs limpios en blanco y negro (sin fondo oscuro) y correos Brevo en tablas inline `max-width: 600px`.
- [ ] Cero emojis Unicode; cero cambios en migraciones/base de datos; compilación limpia (`php artisan view:cache && php artisan view:clear`).