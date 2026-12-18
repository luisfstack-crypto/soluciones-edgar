---
name: soluciones-edgar-frontend-design
description: Diseña y rediseña interfaces de Soluciones Edgar (edgar-solutions, plataforma de servicios e integración DocMX en Laravel 11 + Filament 3 + Livewire + Alpine.js + Tailwind). Úsala siempre que se cree o mejore un recurso de Filament, widget, modal, tabla, formulario, login, registro, portada pública, footer, banner, catálogo, recargas/precios, asesoría, PDF o correo de Brevo, aunque el usuario no mencione "diseño". Abarca móvil, tablet y escritorio, modo claro y oscuro, y una estética operativa moderna, limpia y consistente.
license: Apache-2.0
metadata:
  adapted-from: pos-frontend-design / gemini-frontend-design (Apache-2.0)
  version: "2.0.0"
---

# Diseño frontend y sistema visual para Soluciones Edgar

Soluciones Edgar es una plataforma operativa de gestión de servicios y procesamiento de documentos (DocMX). El objetivo de esta skill no es solo evitar errores técnicos: es producir una interfaz **notablemente pulida, limpia, serena y confiable** —al nivel de un SaaS operativo moderno— en **PC, tablet y móvil**, tanto en modo claro como en modo oscuro, preservando el stack y la lógica de negocio intactos.

## 1. Stack real, identidad por panel y seguridad (prioridad máxima)

- **Stack obligatorio:** Laravel 11 + Filament 3 (Livewire + Alpine.js + Tailwind CSS nativo) + vistas Blade para componentes puntuales, páginas públicas, PDFs y correos de **Brevo**. **No introducir Bootstrap, React, Vue ni librerías frontend externas.**
- **Íconos:** exclusivamente **Heroicons** de Filament o SVG inline limpios. **Cero emojis Unicode** y cero símbolos `✓` de texto en vistas, botones, badges, correos o PDFs.
- **Paletas reales por panel (no unificarlas a la fuerza ni inventar hex oficiales):**
  - `DashboardPanelProvider` (`/app`): `primary` = `Color::Sky` (no llama `->font()`; respetar/verificar la fuente efectiva cargada por Filament en navegador).
  - `AdminPanelProvider` (`/admin`): `primary` = `Color::Indigo`, fuente = **Poppins**.
  - Vistas públicas y de invitado (`layouts/guest.blade.php`, `welcome.blade.php`, `tailwind.config.js`): `sans` = **Figtree**.
  - **Nunca** hardcodear colores hex arbitrarios dentro de vistas de la app o Filament: usar utilidades semánticas (`primary`, `gray`, `success`, `warning`, `danger`, `info`) y las variables nativas del tema de Filament.
- **Identidad real:** usar siempre el logotipo oficial (variantes claro y oscuro) y el favicon desde `public/images/` (nunca monogramas genéricos). Verificar su tamaño y alineación vía `renderHook` para que jamás se recorten ni empujen el encabezado.
- **CSS personalizado limpio:** aprovechar primero el tema de Vite de Filament (`->viteTheme(...)`) si existe o CSS organizado en clases con prefijo `se-` **sin `!important` masivos**. Compilar siempre con `npm run build` y confirmar que no exista un `public/hot` huérfano que oculte cambios en escritorio.
- **Hooks y base de datos intactos:** preservar `wire:model`, `wire:click`, `wire:loading`, `name="..."`, CSRF, policies, roles, permisos, aislamiento entre usuarios/clientes y reglas de precios/DocMX. **Cero migraciones, seeders ni borrado de datos en tareas de UI.**
- **Avisos globales:** mantenerlos centralizados en `banners.blade.php` (carrusel Alpine compacto de `44px` + modal compartido con hash de sesión), sin reintroducir modales de relleno en `DashboardPanelProvider`.

## 2. Lenguaje visual y craft (cómo debe verse la app)

Cuando el usuario pida mejorar o rediseñar la app o una pantalla, **no te limites a micro-parches invisibles**. Eleva la calidad visual de forma perceptible respetando estas reglas:

- **Profundidad por capas (sin exceso de sombras):**
  - Fondo general (`canvas`) ligeramente tintado (`gray-50` en claro / `gray-950` en oscuro).
  - Tarjetas y contenedores (`surface`) con contraste nítido (`white` en claro / `gray-900` en oscuro), borde fino de `1px` (`gray-200` / `white/10`), esquinas consistentes (`rounded-xl` en tarjetas y paneles, `rounded-lg` en botones e inputs, `rounded-full` solo en badges de estado/avatares).
  - Sombras sutiles (`shadow-sm`) solo en modo claro o elementos flotantes (modales, dropdowns); en modo oscuro, priorizar separación por borde fino y tono de superficie.
- **Jerarquía espacial y respiración:**
  - Usar un ritmo de espaciado consistente (`gap-4`/`gap-6`, padding de tarjeta `p-5`/`p-6` en escritorio y `p-4` en móvil).
  - Separar secciones claramente con encabezados de sección (título breve + descripción de 1 línea en texto secundario), nunca apilar bloques pegados sin aire.
  - Alinear el contenido principal con ancho máximo equilibrado y aprovechamiento real de pantalla en PC (sin dejar formularios diminutos flotando en medio del vacío ni líneas de lectura demasiado anchas).
- **Cromo del panel (topbar, sidebar y footer):**
  - Topbar limpia y despejada con logo proporcional, balance de cuenta compacto (`header-balance.blade.php`) y controles bien alineados verticalmente.
  - Sidebar con grupos bien separados, estado activo claro (tinte suave del `primary` del panel + texto de buen contraste) e íconos uniformes.
  - Footer discreto, consistente con la marca real, sin ruido visual.
- **Anatomía de tarjetas KPI (`StatsOverview` / `UserStatsOverview`):**
  - Orden visual claro: etiqueta corta arriba (con ícono sutil en contenedor `rounded-lg` tintado), cifra principal protagonista (`font-mono tabular-nums`, tamaño destacado y alto contraste) y detalle secundario/tendencia o desglose (`Bono promocional`) debajo.
  - Alturas iguales en toda la fila (`items-stretch` / grid uniforme) en escritorio y tablet.
- **Anatomía de pantallas operativas (compra individual, lotes, tarifas, asesoría):**
  - En escritorio (`>= 1024px`), usar composición de **2 columnas asimétricas** cuando haya formulario + resumen (`8/4` o `7/5`): controles de selección/datos a la izquierda y tarjeta **sticky** de resumen de cobro/saldo/CTA a la derecha.
  - En recargas y precios, mostrar de forma clara y diferenciada el **saldo real**, el **bono promocional** (`bono_promocion`), el **total a cobrar** y el **saldo proyectado**, sin exponer datos internos.
- **Anatomía de tablas y barras de herramientas:**
  - Encabezados claros y compactos (`>= 12px`, texto corto en mayúsculas solo si aplica o *sentence case*), alineación numérica a la derecha (`tabular-nums`), texto a la izquierda, estados centrados o consistentes.
  - Filas con padding cómodo, hover sutil solo en `(hover: hover)`, acciones agrupadas horizontalmente a la **misma altura** (sin apilarse de forma despareja).
  - Barra de búsqueda, filtros y botón primario alineados en una misma franja limpia; usar pestañas, *segmented controls* o `<select>` para cambiar modos/periodos.
- **Anatomía de pantallas públicas y auth (`welcome`, `login`, `register`, `profile`, `password reset`):**
  - Diseño editorial-operativo amplio (`max-w-5xl`/`max-w-6xl`), barra superior con logo real + enlaces claros, layout de **2 columnas** en escritorio (contexto operativo real sin fluff a la izquierda + tarjeta de formulario espaciosa con inputs `>= 46px` y botón primario `>= 48px` a la derecha). En móvil, una sola columna limpia con el formulario accesible de inmediato.

## 3. Tipografía, números y privacidad de precios

- Máximo **2 familias tipográficas por pantalla**: la fuente de interfaz de esa superficie (**Poppins** en Admin, efectiva de Filament en Dashboard, **Figtree** en públicas) + `font-mono` para folios, IDs de órdenes DocMX, importes, saldos y bonos.
- Todo importe en **MXN** con formato `es-MX` (`$1,234.50`), alineado a la derecha y con `tabular-nums`.
- Cantidades enteras limpias (sin ceros sobrantes como `.0000`); conservar decimales solo cuando aporten información real.
- Máximo **5 tamaños de cuerpo**, diferenciando jerarquía con peso (`medium`/`semibold`/`bold`) y contraste antes que multiplicando tamaños.
- **Pisos de tamaño:** mínimo **13px** en pantallas operativas, formularios, advertencias, temporizadores, recargas y pedidos; **12px** como piso absoluto en encabezados o tablas densas de reporte. Nunca `10–11px` para información legible.
- Interfaz en *sentence case*; mayúsculas solo en siglas (`MXN`, `ID`, `PDF`, `API`) o encabezados de tabla muy cortos.
- **Privacidad de tarifas y bonos:** en vistas de cliente final, mantener etiquetas discretas como `"Precio especial"` para tiers preferenciales (`Revendedor` / `Mayorista` / personalizado). **Nunca** exponer al cliente porcentajes internos de descuento, costos base de **DocMX**, pisos de costo ni márgenes. Esos datos viven únicamente en vistas de Admin. Mostrar `bono_promocion` claramente separado del saldo real recargado.

## 4. Diseño responsive obligatorio (móvil, tablet y PC)

Verificar y diseñar intencionalmente para los tres contextos en estos viewports: **`390x844`**, **`768x1024`**, **`1024x768`**, **`1280x800`** (y comprobar amplitud en **`1440x900`**).

| Contexto | Ancho | Composición obligatoria |
|---|---|---|
| **Móvil** | `< 768px` (`390x844`) | 1 columna fluida. Sidebar colapsable de Filament. Resumen/totales claros antes del botón principal de acción. Tablas de `> 4` columnas transformadas en **tarjetas apiladas** o con columnas prioritarias visibles + scroll interno controlado. Padding lateral `px-4`. Cero scroll horizontal de página. |
| **Tablet** | `768–1279px` (`768x1024`, `1024x768`) | Rejillas equilibradas de **2 columnas** en KPIs, tarjetas de servicios y acciones rápidas. Controles con `flex-wrap` limpio para evitar choques entre título, switches y botones. Encabezados y logo sin recortarse ni quedar bajo barras fijas. Sin dependencia de hover. |
| **PC / Escritorio** | `>= 1280px` (`1280x800`, `1440x900`) | Rejillas de **3–4 columnas** en KPIs y acciones rápidas; layout **2 columnas asimétrico** con resumen lateral `sticky` en compra/pedidos/auth. Tablas amplias aprovechando bien el ancho, acciones en una sola fila uniforme y navegación fluida por teclado. |

- **Objetivos táctiles:** mínimo **`48x48px`** en acciones principales (enviar pedido, confirmar recarga, iniciar sesión, crear cuenta, CTAs primarios) y **`>= 40x40px`** en controles secundarios (flechas de banner, botones de tabla/cierre, toggles) en móvil y tablet.
- **Hover seguro:** envolver elevaciones, `translateY`, `scale` y sombras de hover dentro de `@media (hover: hover)` para que no queden estados pegados en móvil/tablet.
- **Sin desbordamientos ni recortes:** cero scroll horizontal en `html`/`body`, nombres largos con `min-w-0` + salto controlado o truncamiento con contexto accesible, `overflow-x-auto` exclusivamente en el contenedor interno de la tabla.

## 5. Flujos críticos, estados y accesibilidad

- **Flujos ágiles:** foco inicial lógico en el primer campo útil, etiquetas directas y mínimo de pasos para completar pedidos o recargas.
- **Anti doble envío:** en órdenes individuales/por lotes, recargas, promociones, guardado de tarifas, sincronización DocMX y envíos de correo, usar `wire:loading.attr="disabled"` con indicador visual claro (`Procesando...`, `Guardando...`) y deshabilitado cuando no proceda (saldo insuficiente, no disponible).
- **Estados explícitos (texto + ícono, nunca solo color):** disponible / no disponible (con overlays claros en claro y oscuro), pendiente, en proceso, completado, rechazado, error de sincronización.
- **Acciones destructivas/sensibles:** modal de confirmación explícita (y motivo cuando aplique) en cancelaciones, eliminaciones, ajustes de saldo o desactivación de servicios/promociones.
- **Errores humanos en español:** registrar el detalle técnico en `Log::error(...)` y mostrar mensajes comprensibles en español; **nunca** exponer excepciones crudas de DocMX, Brevo o stack traces al cliente ni al operador.
- **Densidad controlada y estados completos:**
  - Listas largas de avisos: resumen con **conteo + 3 elementos + "Ver todos"**.
  - Gráficas: eje Y en `0` para métricas no negativas y estado vacío explícito (`"Sin movimientos en este periodo"`).
  - Toda lista, tabla, widget, gráfica y modal debe manejar estados de **carga** (skeleton/spinner), **vacío** (mensaje útil + acción sugerida) y **error**.
- **Contraste WCAG AA (`>= 4.5:1`):** comprobado en **modo claro y modo oscuro**. En modo oscuro usar variantes claras del color primario del panel para enlaces/acentos; usar texto `muted` solo para ayudas secundarias, nunca para importes ni estados.
- **Movimiento:** transiciones de **`140–240ms`** con propiedades explícitas (`transform`, `opacity`, `background-color`, `border-color`); **nunca `transition: all` / `transition-all`**. Respetar `@media (prefers-reduced-motion: reduce)`. Sin animaciones decorativas que retrasen tareas operativas.

## 6. PDFs, impresión y correos de Brevo

- **PDFs e impresión:** fondo blanco puro y tinta oscura de alto contraste (sin fugas de modo oscuro), márgenes seguros y `page-break-inside: avoid` en bloques de totales. Logo incrustado de forma segura (data URI base64 si existe localmente) con fallback limpio al nombre de la empresa.
- **Correos transaccionales (Brevo):** maquetar con **tablas HTML (`max-width: 600px`) y CSS 100% en línea** (sin depender de `<style>` ni `!important` ni clases Tailwind). Contraste `>= 4.5:1` en botones CTA (por ejemplo `#0369a1` o `#4338ca` con texto blanco; nunca `#0ea5e9` blanco sobre azul claro). Como el transporte API de Brevo no conserva referencias `CID`, usar URL pública confiable del logo (incrustación solo donde aplique) y fallback de texto con el nombre de la empresa. Cero `✓` Unicode: usar píldora textual estilizada (`Completado`).

## 7. Prohibiciones explícitas

- No hacer parches mínimos de 3–5 líneas cuando se pide mejorar o rediseñar una vista completa.
- No meter marketing vacío, métricas inventadas, etiquetas `"LIVE"` falsas, imágenes decorativas generadas ni datos ficticios presentados como reales.
- No usar emojis Unicode, `transition-all`, `!important` masivos, clases Bootstrap ni colores hex arbitrarios en vistas de la app.
- No exponer costos DocMX, pisos de costo, márgenes ni porcentajes internos fuera de Admin.

## 8. Idioma y commits

- **Inglés:** código PHP/Blade/JS, clases CSS (`se-*`), identificadores, comentarios técnicos y commits semánticos (`feat(ui): ...`, `style(ui): ...`, `fix(ui): ...`).
- **Español:** textos visibles de la interfaz, etiquetas, botones, notificaciones, correos, PDFs y resúmenes finales.

## 9. Lista de verificación antes de entregar

- [ ] Mejora visual real y perceptible en PC, tablet y móvil (no solo ajustes mínimos).
- [ ] Respeta el stack (Laravel 11 + Filament 3 + Livewire + Alpine + Tailwind) y la paleta/fuente de cada panel (`Sky` en Dashboard, `Indigo` + `Poppins` en Admin, `Figtree` en públicas).
- [ ] Assets compilados (`npm run build`), sin `public/hot` huérfano, vistas compilables (`php artisan view:cache && php artisan view:clear`).
- [ ] Modo claro y modo oscuro con contraste WCAG AA (`>= 4.5:1`) comprobado.
- [ ] Capturas reales inspeccionadas en `390x844`, `768x1024`, `1024x768`, `1280x800` (y revisión de amplitud en `1440x900`), sin scroll horizontal ni elementos encimados/recortados.
- [ ] Objetivos táctiles `>= 48px` (primarios) y `>= 40px` (secundarios) en móvil/tablet; hover bajo `@media (hover: hover)`.
- [ ] `font-mono tabular-nums` y formato `es-MX` en importes; enteros sin `.0000`; texto `>= 13px` operativo (`>= 12px` tablas densas).
- [ ] `"Precio especial"` discreto sin filtrar costos DocMX; `bono_promocion` separado del saldo real.
- [ ] Anti doble envío (`wire:loading.attr="disabled"`) y excepciones sanitizadas (`Log::error` + mensaje claro en español).
- [ ] Logo y favicon reales presentes en paneles, auth, `welcome`, footer y correos Brevo (`max-width: 600px`, inline CSS, sin `✓` ni `!important`).
- [ ] Cero emojis Unicode; cero cambios en migraciones o base de datos.