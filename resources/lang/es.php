<?php

declare(strict_types=1);

/* Textos de interfaz en español (convenciones: ver fr.php). */
return [
    'routes' => [
        'about'    => 'nosotros',
        'gallery'  => 'galeria',
        'projects' => 'proyectos',
        'blog'     => 'blog',
        'tag'      => 'etiqueta',
        'contact'  => 'contacto',
        'legal'    => 'aviso-legal',
        'privacy'  => 'privacidad',
    ],

    'brand' => [
        'name'           => 'À Travers Nos Yeux',
        'tagline'        => 'Fotógrafos aficionados',
        'footer_tagline' => 'Fotógrafos aficionados — Francia',
        'home_link'      => ':name :tagline, volver al inicio', // repite el texto visible (WCAG 2.5.3)
    ],

    'nav' => [
        'label'    => 'Navegación principal',
        'menu'     => 'Menú',
        'home'     => 'Inicio',
        'about'    => 'Nosotros',
        'gallery'  => 'Galería',
        'projects' => 'Proyectos',
        'blog'     => 'Blog',
        'contact'  => 'Contacto',
    ],

    'lang_menu' => [
        'button' => ':code, elegir idioma (idioma actual: :lang)',
        'close'  => 'Cerrar el menú de idiomas',
        'list'   => 'Idiomas disponibles',
    ],

    'a11y' => [
        'skip_to_content' => 'Ir al contenido',
        'external_link'   => '(se abre en una pestaña nueva)',
    ],

    'footer' => [
        'about'     => 'Sobre nosotros',
        'nav'       => 'Mapa del sitio',
        'copyright' => '© :year :name. Todos los derechos reservados.',
        'legal'     => 'Aviso legal',
        'privacy'   => 'Privacidad',
        'legal_description'   => 'Aviso legal de :name: editor del sitio, alojamiento, derechos sobre las fotografías y créditos.',
        'privacy_description' => 'Privacidad en :name: datos del formulario de contacto, medición de audiencia sin cookies ni direcciones IP, y tus derechos.',
        'social'    => 'Redes sociales',
        'legal_nav' => 'Información legal',
    ],

    'social' => [
        'facebook'  => 'Facebook',
        'x'         => 'X / Twitter',
        'instagram' => 'Instagram',
    ],


    'errors' => [
        '404_title' => 'Página no encontrada',
        '404_text'  => 'Esta página no existe o ha sido trasladada.',
        '500_title' => 'Se ha producido un error',
        '500_text'  => 'El problema ha quedado registrado. Inténtelo de nuevo en unos instantes.',
        '503_title' => 'Sitio no disponible temporalmente',
        '503_text'  => 'Volvemos enseguida. Inténtelo de nuevo en unos minutos.',
        'back_home' => 'Volver al inicio',
    ],
    'home' => [
        'meta_title'    => 'Fotos de los Dolomitas y Francia',
        'description'    => 'Fotografías de Anaé y Yann, fotógrafos aficionados: Dolomitas de Brenta, Trentino, Châteauroux, Limoges e Indre. Montaña, naturaleza, ciudades y retratos.',
        'gallery_intro'  => 'Siete temas, siete franjas: páselas con el ratón o recórralas con el teclado.',
        'photo_count'    => ':count foto|:count fotos',
        'projects_all'   => 'Todos nuestros proyectos',
        'donate_icon'    => 'Apoyo',
    ],

    'gallery' => [
        'meta_title'  => 'Galería de fotos: montaña, ciudades, retratos',
        'full_size'   => 'Ver a tamaño completo',
        'title'       => 'Galería',
        'empty'       => 'Las fotos de esta categoría llegarán pronto.',
        'all'         => 'Todas las categorías',
        'others'      => 'Las demás categorías',
        'open'        => 'Ampliar la foto',
        'description' => 'Las fotos de Anaé y Yann en siete temas: montaña, naturaleza, ciudad, monumentos, animales, litoral y retratos.',
        'category_description' => ':name: una selección de fotos de Anaé y Yann, fotógrafos aficionados. Haz clic en una imagen para verla en grande.',
    ],

    'lightbox' => [
        'page'     => 'Página de la foto',
        'label'    => 'Visor de fotos',
        'close'    => 'Cerrar el visor',
        'prev'     => 'Foto anterior',
        'next'     => 'Foto siguiente',
        'position' => 'Foto :n de :total',
    ],

    'projects' => [
        'title'   => 'Nuestros proyectos',
        'description' => 'Series fotográficas de largo recorrido de Anaé y Yann: la historia de cada proyecto y sus imágenes, del reportaje al paisaje.',
        'empty'   => 'Todavía no hay proyectos publicados.',
        'series'  => 'La serie',
        'all'     => 'Todos los proyectos',
        'next'    => 'Proyecto siguiente',
    ],

    'blog' => [
        'gallery'    => 'En imágenes',
        'title'      => 'Blog',
        'intro'      => 'Cuadernos de salidas, entresijos de las tomas y material.',
        'description' => 'El blog de Anaé y Yann, fotógrafos aficionados: cuadernos de salidas, entresijos de las tomas y material fotográfico.',
        'empty'      => 'Todavía no hay artículos publicados.',
        'empty_tag'  => 'Todavía no hay artículos con esta etiqueta.',
        'tag_title'  => 'Artículos: :tag',
        'all'        => 'Todos los artículos',
        'filter'     => 'Filtrar por etiqueta',
        'read'       => 'Leer el artículo',
        'published'  => 'Publicado el :date',
        'back'       => 'Volver al blog',
        'tags'       => 'Etiquetas del artículo',
    ],

    'pagination' => [
        'label' => 'Páginas',
        'prev'  => 'Página anterior',
        'next'  => 'Página siguiente',
        'page'  => 'Página :n de :total',
    ],

    'contact' => [
        'description'  => 'Escribe a Anaé y Yann, fotógrafos aficionados: ¿una pregunta sobre una foto, un proyecto o el sitio? Usa el formulario de contacto.',
        'name'         => 'Su nombre',
        'email'        => 'Su correo electrónico',
        'email_help'   => 'Solo para responderle.',
        'message'      => 'Su mensaje',
        'required'     => 'obligatorio',
        'send'         => 'Enviar el mensaje',
        'honeypot'     => 'Deje este campo vacío',
        'sent_title'   => 'Mensaje enviado',
        'sent'         => 'Gracias, hemos recibido su mensaje. Le responderemos por correo electrónico.',
        'errors_title' => 'El mensaje no se ha enviado. Corrija lo siguiente:',
        'error_name'   => 'Indique su nombre (120 caracteres como máximo).',
        'error_email'  => 'Indique un correo electrónico completo, por ejemplo nombre@ejemplo.es.',
        'error_message' => 'Escriba un mensaje de 10 a 5000 caracteres.',
        'error_expired' => 'El formulario ha caducado. Revise su mensaje y vuelva a enviarlo.',
        'error_rate'   => 'Se han enviado demasiados mensajes desde su conexión. Inténtelo de nuevo dentro de una hora.',
        'privacy'      => 'Sus datos solo sirven para responderle y se borran a los 12 meses.',
        'privacy_link' => 'Leer la política de privacidad',
        'direct'       => '¿Prefiere escribir directamente?',
    ],

    'about' => [
        'meta_title'  => 'Anaé y Yann, fotógrafos aficionados',
        'title'       => 'Nosotros',
        'description' => 'Anaé y Yann, dos fotógrafos aficionados: quiénes somos y cómo fotografiamos.',
    ],
];
