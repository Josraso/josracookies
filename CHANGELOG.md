# Changelog

## 1.2.1 — 2026-12-06
- Las tiendas que venían de la 1.0.x tenían el módulo colgado del nombre antiguo del hook de cabecera. PrestaShop lo seguía ejecutando, pero dejaba un aviso de obsoleto en el registro de errores del servidor en **cada visita a la tienda** y, si también estaba registrado el nombre nuevo, el banner se montaba dos veces. Al actualizar, el registro pasa solo al hook correcto, sin tener que reinstalar ni tocar nada.
- La corrección se aplica también sola al entrar en el back-office, para las actualizaciones subidas por FTP.

## 1.2.0 — 2026-12-03
- Actualizaciones desde el servidor de josra: aviso de versión nueva en la configuración del módulo (y en el gestor de módulos en PrestaShop 8.1 o superior) y botón «Actualizar ahora».
- Los vídeos, mapas y demás iframes bloqueados muestran un aviso con el botón «Aceptar y mostrar» en lugar de un hueco en blanco.
- Google Consent Mode v2: si el visitante ya decidió, se envía su decisión desde el principio de la página (antes solo al terminar de cargar), con espera de 500 ms y redacción de datos de anuncios mientras no haya consentimiento.
- Ya no se tocan los scripts que no son JavaScript (por ejemplo los datos estructurados JSON-LD), aunque contengan un patrón; los scripts de tipo «module» se reactivan con su tipo.
- Catálogo con 12 rastreadores más: Google Ads (conversiones), LinkedIn, Pinterest, X/Twitter, Microsoft Ads, Snapchat, Klaviyo, HubSpot, Mailchimp, Yandex Metrica, Google Maps (API) y Spotify. Al actualizar solo se añaden estos: los que hayas borrado no vuelven.
- Registro de consentimientos más seguro: solo acepta peticiones POST con un identificador válido, toma el navegador de la propia petición y limita a 30 registros por visitante y hora.
- Se espera a que salga el registro del consentimiento antes de recargar la página (antes la recarga podía cortarlo).
- Cookie de consentimiento con «Secure» en tiendas con https.
- Configuración: se validan colores, URL de la política, posición y estilo; los patrones se validan al guardar (mínimo 3 caracteres) y las categorías y tipos de búsqueda salen en castellano.
- El enlace «Más información» y los colores del banner se escapan correctamente.
- `new Image()` de otros scripts sigue funcionando igual con el guardián activo.
- Compatible con PHP 5.6 a 8.x y PrestaShop 1.7 a 9.

## 1.1.1 — 2026-11-17
- Guardar la configuración ya no da error en PrestaShop 8 y 9 (por ejemplo al quitar «Mostrar botón flotante…»). Los formularios de la configuración, de los patrones, el filtro del registro de consentimientos y su paginación enviaban a una dirección relativa que, con la configuración abierta por la ruta nueva de PrestaShop, acababa en una página que no existe.

## 1.1.0
- Exportar e importar el catálogo de patrones (JSON), textos del banner por idioma, versión de la política para pedir de nuevo el consentimiento, modo «solo auditar» y banner en caja de esquina.
