<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Identidad y versionado de SIGRA.
 *
 * La versión se muestra en el navbar, el footer y la página Acerca de.
 * Se puede sobrescribir con sigra.version y sigra.build en .env.
 */
class Sigra extends BaseConfig
{
    public string $apiToken = '';

    public string $project = 'SIGRA';
    public string $tagline = 'Monitor sísmico global y red ciudadana';
    public string $version = '1.4.2.0';
    public string $releaseName = 'Arquitectura AZYRON MVC y recuperación sísmica';
    public string $releaseDate = '2026-12-16';
    public string $build = '20261216.1';
    public string $channel = 'stable';
    public string $apiVersion = 'v1';
    public string $mobileVersion = '1.0.0.0';
    public string $license = 'MIT';
    public string $author = 'Andrés Felipe Loaiza Granobles';

    /**
     * Días de histórico sísmico que se conservan en la base de datos.
     * El feed oficial del SGC solo publica 5 días, así que este valor
     * solo limita el archivo histórico. 0 desactiva la purga.
     */
    public int $sismosRetentionDays = 730;

    /** Máximo de eventos que devuelve el histórico en una consulta. */
    public int $historicoLimit = 500;

    /**
     * Historial de versiones. Se muestra en /acerca-de.
     *
     * @var array<string, array{date: string, name: string, summary: string, changes: list<string>}>
     */
    public array $changelog = [
        '1.4.2.0' => [
            'date' => '2026-12-16',
            'name' => 'Arquitectura AZYRON MVC y recuperación sísmica',
            'summary' => 'Consolidación MVC centralizada, sincronización sísmica y mejoras de seguridad verificadas localmente.',
            'changes' => [
                'Consolidación de las ocho entidades funcionales en la arquitectura MVC AZYRON, preservando operaciones, permisos y contratos existentes.',
                'Recuperación de la sincronización con seis catálogos sísmicos mediante configuración TLS verificable.',
                'Auditoría y pruebas locales de esquema, API, red móvil, alertas, mapa, tareas y reversión; sin despliegue ni notificaciones reales.',
            ],
        ],
        '1.4.1.0' => [
            'date' => '2026-11-26',
            'name' => 'Sincronización autónoma y privacidad',
            'summary' => 'Catálogo actualizado por cron sin visitas y autorización explícita de reportes ciudadanos.',
            'changes' => [
                'Instalador de cron por usuario, idempotente, con comprobación cada minuto y límites compartidos con el mapa.',
                'Ejecución CLI independiente del navegador, logs diarios UTC y códigos de salida ante fallos de sincronización.',
                'Documentos de privacidad, tratamiento de datos, cookies y términos en español e inglés.',
                'Consentimiento con versión y fecha en reportes ciudadanos; configuración de contacto requerida.',
                'El mapa deja de usar geolocalización por IP tras denegar GPS.',
            ],
        ],
        '1.4.0.0' => [
            'date' => '2026-11-20',
            'name' => 'Mapa mundial y experiencia móvil',
            'summary' => 'Mapa 2D/3D adaptable a móviles y zonificación mundial de amenaza sísmica.',
            'changes' => [
                'Diseño móvil y tablet con controles plegados, panel de eventos accesible y ajuste al teclado y orientación.',
                'Capa mundial de amenaza sísmica GEM v2026.1, con escala fija de colores independiente de los sismos recientes.',
                'Capas Esri de la beta.2 recuperadas; elimina relieve, edificios 3D y sus descargas.',
                'Inicio sobre la ubicación disponible, sin guardar la posición de la cámara.',
                'Hipocentros a profundidad real, radio de cercanía y listado lateral redimensionable.',
            ],
        ],
        '1.4.0.1-beta.2' => [
            'date' => '2026-11-19',
            'name' => 'Catálogo unificado y paginación',
            'summary' => 'Un sismo con varias fuentes y navegación paginada en el mapa y el histórico.',
            'changes' => [
                'Correlación con el catálogo guardado para incorporar fuentes tardías y conservar referencias durante fallos parciales.',
                'Un sismo reúne varias agencias en mapa, listado, detalle y API; los filtros reconocen cualquiera de sus fuentes.',
                'Duplicados existentes conservados como alias, con enlaces y reportes ciudadanos asociados al evento unificado.',
                'Páginas de 20, 50 o 100 sismos en el listado del mapa y el histórico; filtros, orden y página conservados durante las actualizaciones.',
                'Histórico paginado desde la base de datos, sin el límite anterior de 500 eventos y con orden estable.',
                'Nueva migración aditiva de identidad canónica, sin cambios en las dependencias Composer ni en la versión del contrato API v1.',
            ],
        ],
        '1.4.0-beta.1' => [
            'date' => '2026-11-19',
            'name' => 'Globo 3D experimental',
            'summary' => 'Primera beta del mapa CesiumJS, con respaldo 2D y catálogo SGC completo.',
            'changes' => [
                'Globo CesiumJS 1.146 en el mapa principal, con filtros, radio, ubicación y reproducción conservados.',
                'Controles de vistas y cuatro capas agrupados a la derecha, plegables y adaptados a móvil y tema oscuro.',
                'Mapa Leaflet 2D disponible y recuperación automática ante fallos de carga o WebGL.',
                'Feed SGC completo de cinco días, incluidos sismos menores de magnitud 2.',
                'Referencias históricas entre fuentes conservadas ante actualizaciones parciales y auditoría de sincronización de solo lectura.',
            ],
        ],
        '1.3.1.3' => [
            'date' => '2026-11-19',
            'name' => 'Conexión SGC recuperada',
            'summary' => 'Compatibilidad HTTP restaurada para recuperar la consulta del catálogo oficial SGC.',
            'changes' => [
                'User-Agent compatible con SGC, conservando la versión de SIGRA y el repositorio público.',
                'Verificación TLS, caché compartida, intervalo de quince minutos y pausas existentes conservados.',
                'Regresión automatizada y comprobación real con HTTP 200 y 100 eventos normalizados.',
            ],
        ],
        '1.3.1.2' => [
            'date' => '2026-11-13',
            'name' => 'Estado de fuentes y pausas progresivas',
            'summary' => 'Estado de las conexiones visible y pausas progresivas ante rechazos de los proveedores.',
            'changes' => [
                'Panel en Acerca de con estado de las seis fuentes, código HTTP y fechas del último intento, resultado y respuesta válida.',
                'Próxima consulta permitida visible; actualizar el panel no consulta proveedores ni modifica sus pausas.',
                'HTTP 401/403: dos horas tras el primer fallo consecutivo y 24 horas desde el segundo, para todas las fuentes.',
                'Una respuesta válida reinicia el contador; Retry-After y las pausas existentes se respetan.',
                'Panel en español e inglés, adaptable a móvil, con estados antiguos sin fechas inventadas.',
            ],
        ],
        '1.3.1.1' => [
            'date' => '2026-11-13',
            'name' => 'Intervalo de consultas SGC',
            'summary' => 'El intervalo mínimo entre consultas al SGC aumenta de cinco a quince minutos.',
            'changes' => [
                'Intervalo de quince minutos por host SGC, compartido por mapa, CLI y procesos PHP.',
                'Las demás fuentes conservan su intervalo mínimo de cinco minutos; el timeout SGC sigue en diez segundos.',
                'Pruebas sin red verifican el intervalo SGC y la protección compartida entre URLs.',
            ],
        ],
        '1.3.1' => [
            'date' => '2026-11-13',
            'name' => 'Cabeceras HTTP y recuperación de fuentes',
            'summary' => 'Lectura de cabeceras Cache-Control repetidas sin rechazar respuestas válidas de los proveedores.',
            'changes' => [
                'Lectura de cabeceras Cache-Control repetidas sin rechazar respuestas válidas de los proveedores.',
                'Respuesta HTTP entrante sin las cabeceras predeterminadas de páginas HTML de CodeIgniter.',
                'Retry-After múltiple respeta la espera más larga; validadores ETag y Last-Modified contradictorios no se reutilizan.',
                'Rutas con métodos GET/POST en mayúsculas para eliminar avisos deprecados repetidos.',
                'Pruebas con respuestas reales de CodeIgniter para cabeceras múltiples, 304 y no-store; pausas y límites conservados.',
            ],
        ],
        '1.3.0' => [
            'date' => '2026-11-13',
            'name' => 'Fuentes globales, consultas responsables y mapa corregido',
            'summary' => 'Seis fuentes oficiales, protección persistente de proveedores y reparación de las coordenadas USGS del mapa y el histórico.',
            'changes' => [
                'EMSC, GeoNet, GEOFON/GFZ e INGV integrados con SGC y USGS en catálogo, API y filtros; referencias conservadas al correlacionar.',
                'Consultas compartidas entre mapa y cron, mínimo de cinco minutos por proveedor, caché condicional y pausas persistentes ante 403/429.',
                'Respeto de Retry-After y Cache-Control, espera progresiva ante fallos e identificación pública de SIGRA; USGS usa su feed estático cuando es compatible.',
                'Latitud y longitud USGS corregidas; migración idempotente y SQL alternativo para reparar datos antiguos conservando auditoría.',
                'Validación de coordenadas al dibujar y límites verticales del mapa; estado degradado por fuente y traducciones ES/EN actualizados.',
                'Regresiones de normalización, seis fuentes, pausas HTTP, reparación MySQL y proyección Leaflet en navegador.',
            ],
        ],
        '1.2.1' => [
            'date' => '2026-11-12',
            'name' => 'Instalación reproducible y robustez del backend',
            'summary' => 'Instalación Composer reproducible, registro seguro de dispositivos, proveedores validados y estado de actualización visible.',
            'changes' => [
                'Identidad y autoload Composer corregidos, lock compatible con PHP 8.2 e instalación documentada desde cero.',
                'Generación local de secretos sin exponer valores ni reemplazar claves existentes; reinicio remoto por HTTP retirado.',
                'Registro de UUID existente protegido con el token vigente; rotación autenticada que invalida el anterior.',
                'Validación de campos y enlaces externos, verificación TLS, reintentos acotados y umbral de magnitud en la correlación.',
                'Estado de actualización del catálogo visible, assets compatibles con ambas raíces web y APIs fuera de la caché PWA.',
                'Documentación ES/EN coherente, Android separado y experimentalidad explícita; PHPStan y pruebas MySQL aisladas en CI.',
            ],
        ],
        '1.2.0' => [
            'date' => '2026-11-12',
            'name' => 'Arquitectura modular y sincronización automática',
            'summary' => 'Monolito modular con casos de uso, vistas de presentación, auditoría y actualización automática de fuentes desde el mapa sin cron obligatorio.',
            'changes' => [
                'Módulos por capacidad: catálogo, ingesta, reportes ciudadanos, sensores, alertas y sistema, con contratos y dependencias explícitos.',
                'Controladores ligeros y vistas de presentación; consulta y procesamiento fuera de Views, con JavaScript del catálogo en archivos públicos.',
                'Actualización automática del mapa con caché compartida de 60 segundos, bloqueo de concurrencia y conservación de datos ante fallos; cron opcional.',
                'Rutas antiguas conservadas, endpoints /api/v1, errores versionados, IDs de correlación y contrato OpenAPI.',
                'Auditoría de lotes y decisiones de alerta en dos tablas nuevas, con alerta y decisión en la misma transacción antes de la entrega.',
                'Simulaciones aisladas, interruptor de publicación y cancelación de alertas desde la consola del servidor.',
                'Correlación SGC/USGS con referencias de ambas fuentes y conservación de candidatos ambiguos.',
                'Pruebas de arquitectura, contratos HTTP, actualización automática y persistencia en MySQL aislado, además de documentación de despliegue.',
            ],
        ],
        '1.1.1' => [
            'date' => '2026-11-12',
            'name' => 'Reportes contrastados con SGC',
            'summary' => 'Los reportes ciudadanos permanecen privados y solo aportan un conteo a un sismo oficial del SGC tras alcanzar el umbral de participantes.',
            'changes' => [
                'Una sola tabla citizen_reports en la misma base MySQL; los reportes no crean eventos sísmicos.',
                'Mínimo de tres participantes distintos y coincidencia única con SGC en tiempo y distancia; casos ambiguos siguen pendientes.',
                'Conteo “Reportado por N usuarios” en mapa, listado, histórico, detalle y API, separado del dato oficial de reportes sentidos.',
                'CSRF, desafío de sesión de un solo uso, campo trampa y límites de frecuencia por sesión y red.',
                'Identificadores HMAC, deduplicación por red e IPv6 /64 y retención acotada de datos privados.',
                'Reportes antiguos ocultos en las consultas públicas, sin borrarlos ni contarlos como participantes identificados.',
                'Edición y eliminación públicas bloqueadas para impedir cambios sin autenticación en eventos oficiales.',
                'Pruebas de lógica y de protección HTTP; prueba MySQL con datos temporales revertidos en la base existente.',
            ],
        ],
        '1.1.0' => [
            'date' => '2026-11-12',
            'name' => 'API y contratos',
            'summary' => 'Validación de entradas y respuestas JSON coherentes en la API de sismos y de la red ciudadana.',
            'changes' => [
                'Validación de coordenadas, radio, orden y parámetros numéricos antes de consultar datos.',
                'Validación del cuerpo JSON y normalización de booleanos en las solicitudes de dispositivos.',
                'Respuestas JSON y Cache-Control no-store también en errores de autenticación y persistencia.',
                'Cabeceras X-SIGRA-Version y X-API-Version en las respuestas de ambas APIs.',
                'Comparación de claves con hash_equals y rechazo de rutas protegidas sin clave configurada en producción.',
                'Tokens de dispositivo opcionales inválidos devuelven 401 en lugar de tratarse como anónimos.',
                'Rutas y campos de Android conservados; el contrato de la API sigue en v1.',
                'Documentación de ambas APIs y pruebas de rutas CGI y respuestas con persistencia aislada.',
            ],
        ],
        '1.0.4' => [
            'date' => '2026-11-12',
            'name' => 'Filtros y presentación',
            'summary' => 'Correcciones del filtro por distancia, traducción del historial e iconos vectoriales.',
            'changes' => [
                'Selector de radio disponible desde el inicio y solicitud de ubicación al elegir una distancia.',
                'Tiempo límite y reintento de geolocalización por IP; preferencias utilizables sin almacenamiento local.',
                'Traducción completa del historial y del canal de versiones en español e inglés.',
                'Sustitución de emojis de la interfaz por iconos SVG locales.',
                'Renovación de caché y actualización por red de scripts y estilos.',
                'Pruebas de regresión del filtro de distancia sin navegador ni MySQL.',
            ],
        ],
        '1.0.3' => [
            'date' => '2026-11-11',
            'name' => 'Alcance global',
            'summary' => 'SIGRA deja de ser solo Colombia: unifica SGC y USGS en un único mapa mundial con filtro por radio desde la ubicación del usuario.',
            'changes' => [
                'Ingesta unificada de SGC (Colombia) y USGS (mundo) en la misma tabla y el mismo mapa.',
                'Deduplicación automática entre fuentes para no mostrar dos veces el mismo sismo.',
                'Filtro “Cerca de mí” con radio configurable (50 km a 5.000 km) y orden por distancia.',
                'Filtro por fuente y búsqueda por lugar en todo el mundo.',
                'Filtro por rango de magnitud (M2.5+ a M6+) y panel de filtros compacto y plegable.',
                'Interfaz bilingüe español/inglés con selector en el navbar y traducción automática.',
                'Nuevos iconos y colores para “Reportar sismo” y las alertas del navegador.',
                'Avisos legales de terceros en LICENSE y THIRD_PARTY_NOTICES.md.',
                'Sincronización global con caché en disco y comando `php spark sigra:sync` para cron.',
                'API `/api/sismos/recent` con lat, lng, radius_km y order=distancia.',
                'Ficha técnica adaptada a USGS (alerta, tsunami, significancia y reporte oficial).',
                'Preparación open source: README, licencia, guía de contribución, seguridad y .env de ejemplo.',
            ],
        ],
        '1.0.2' => [
            'date' => '2026-11-03',
            'name' => 'Red en vivo',
            'summary' => 'La red ciudadana pasa al navbar, se eliminan los SMS y llegan las alertas del navegador, la PWA y la propagación animada de ondas.',
            'changes' => [
                '“Red en vivo” como entrada principal del navbar, con contador de teléfonos y estado de alerta.',
                'Alertas del navegador con Web Notifications, sonido y overlay de emergencia con cuenta atrás hasta la onda S.',
                'PWA instalable: manifest, service worker, iconos y página offline.',
                'Propagación animada de ondas P y S sobre el mapa de /red.',
                'Panel “Tu riesgo ahora” con distancia, ETA y nivel de riesgo usando la ubicación solo en el navegador.',
                'Reproducción animada de la actividad sísmica en /sismos.',
                'Alertas compartibles desde /red con Web Share API o portapapeles.',
                'Eliminación completa de SMS, OTP, Twilio y la tabla sms_subscriptions.',
                'Endurecimiento de .htaccess, health check con versión y documentación de pruebas.',
            ],
        ],
        '1.0.1' => [
            'date' => '2026-11-03',
            'name' => 'Red de teléfonos',
            'summary' => 'Primera versión de la red ciudadana de ondas P y de la app Android.',
            'changes' => [
                'Backend de red: dispositivos, detecciones, alertas y entregas.',
                'Fusión TDOA, estimación de magnitud, confianza y ETA de onda S.',
                'API /api/red/* para registro, latido, detección y alertas.',
                'Panel público /red con estadísticas y mapa de la red.',
                'App Android con servicio en primer plano, sensor y notificaciones.',
                'FCM opcional y polling de respaldo.',
            ],
        ],
        '1.0.0' => [
            'date' => '2026-09-21',
            'name' => 'Mapa sísmico',
            'summary' => 'Primera versión pública del visor de eventos del SGC.',
            'changes' => [
                'Mapa interactivo con Leaflet y OpenStreetMap.',
                'Sincronización con el feed oficial del SGC.',
                'Histórico consultable, filtros y ficha técnica del evento.',
                'Reporte ciudadano de ubicación.',
                'Temas claro/oscuro y alertas visuales y sonoras.',
            ],
        ],
    ];

    public function __construct()
    {
        $this->apiToken = trim((string) (env('APP_API_TOKEN') ?: env('app.apiToken') ?: env('app_apiToken') ?: ''));

        parent::__construct();

        $this->version = (string) env('sigra.version', $this->version);
        $this->build = (string) env('sigra.build', $this->build);
        $this->channel = (string) env('sigra.channel', $this->channel);
        $this->sismosRetentionDays = (int) env('sigra.sismosRetentionDays', $this->sismosRetentionDays);
        $this->historicoLimit = (int) env('sigra.historicoLimit', $this->historicoLimit);
    }

    public function label(): string
    {
        return 'v' . $this->version;
    }
}
