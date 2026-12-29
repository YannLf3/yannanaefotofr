<?php

declare(strict_types=1);

/* Interface texts in English (see fr.php for conventions). */
return [
    'routes' => [
        'about'    => 'about',
        'gallery'  => 'gallery',
        'projects' => 'projects',
        'blog'     => 'blog',
        'tag'      => 'tag',
        'contact'  => 'contact',
        'legal'    => 'legal-notice',
        'privacy'  => 'privacy',
    ],

    'brand' => [
        'name'           => 'À Travers Nos Yeux',
        'tagline'        => 'Amateur photographers',
        'footer_tagline' => 'Amateur photographers — France',
        'home_link'      => ':name :tagline, back to home page', // repeats the visible text (WCAG 2.5.3)
    ],

    'nav' => [
        'label'    => 'Main navigation',
        'menu'     => 'Menu',
        'home'     => 'Home',
        'about'    => 'About us',
        'gallery'  => 'Gallery',
        'projects' => 'Projects',
        'blog'     => 'Blog',
        'contact'  => 'Contact',
    ],

    'lang_menu' => [
        'button' => ':code, choose language (current language: :lang)',
        'close'  => 'Close language menu',
        'list'   => 'Available languages',
    ],

    'a11y' => [
        'skip_to_content' => 'Skip to content',
        'external_link'   => '(opens in a new tab)',
    ],

    'footer' => [
        'about'     => 'About us',
        'nav'       => 'Site map',
        'copyright' => '© :year :name. All rights reserved.',
        'legal'     => 'Legal notice',
        'privacy'   => 'Privacy',
        'legal_description'   => 'Legal notice for :name: site publisher, hosting provider, photo copyright and credits.',
        'privacy_description' => 'Privacy on :name: contact form data, audience measurement without cookies or IP addresses, and your rights.',
        'social'    => 'Social media',
        'legal_nav' => 'Legal information',
    ],

    'social' => [
        'facebook'  => 'Facebook',
        'x'         => 'X / Twitter',
        'instagram' => 'Instagram',
    ],


    'errors' => [
        '404_title' => 'Page not found',
        '404_text'  => 'This page does not exist or has been moved.',
        '500_title' => 'Something went wrong',
        '500_text'  => 'The problem has been logged. Please try again in a moment.',
        '503_title' => 'Site temporarily unavailable',
        '503_text'  => 'We will be back very soon. Please try again in a few minutes.',
        'back_home' => 'Back to home page',
    ],
    'home' => [
        'meta_title'    => 'Photos of the Dolomites and France',
        'description'    => 'Photographs by Anaé and Yann, amateur photographers: Brenta Dolomites, Trentino, Châteauroux, Limoges and the Indre. Mountains, nature, towns, portraits.',
        'gallery_intro'  => 'Seven themes, seven strips: hover over them or browse them with the keyboard.',
        'photo_count'    => ':count photo|:count photos',
        'projects_all'   => 'All our projects',
        'donate_icon'    => 'Support',
    ],

    'gallery' => [
        'meta_title'  => 'Photo gallery: mountains, towns, portraits',
        'full_size'   => 'View full size',
        'title'       => 'Gallery',
        'empty'       => 'Photos for this category are coming soon.',
        'all'         => 'All categories',
        'others'      => 'Other categories',
        'open'        => 'Enlarge photo',
        'description' => 'Photos by Anaé and Yann in seven themes: mountains, nature, cities, monuments, animals, coastline and portraits.',
        'category_description' => ':name: a selection of photos by Anaé and Yann, amateur photographers. Click any picture to see it full size.',
    ],

    'lightbox' => [
        'page'     => 'Photo page',
        'label'    => 'Photo viewer',
        'close'    => 'Close the viewer',
        'prev'     => 'Previous photo',
        'next'     => 'Next photo',
        'position' => 'Photo :n of :total',
    ],

    'projects' => [
        'title'   => 'Our projects',
        'description' => 'Long-form photo series by Anaé and Yann: the story behind each project and its pictures, from reportage to landscapes.',
        'empty'   => 'No projects published yet.',
        'series'  => 'The series',
        'all'     => 'All projects',
        'next'    => 'Next project',
    ],

    'blog' => [
        'gallery'    => 'In pictures',
        'title'      => 'Blog',
        'intro'      => 'Field notes, behind-the-scenes stories and gear.',
        'description' => 'The blog of Anaé and Yann, amateur photographers: field notes, behind-the-scenes stories and photo gear.',
        'empty'      => 'No articles published yet.',
        'empty_tag'  => 'No articles with this tag yet.',
        'tag_title'  => 'Articles: :tag',
        'all'        => 'All articles',
        'filter'     => 'Filter by tag',
        'read'       => 'Read the article',
        'published'  => 'Published on :date',
        'back'       => 'Back to the blog',
        'tags'       => 'Article tags',
    ],

    'pagination' => [
        'label' => 'Pages',
        'prev'  => 'Previous page',
        'next'  => 'Next page',
        'page'  => 'Page :n of :total',
    ],

    'contact' => [
        'description'  => 'Write to Anaé and Yann, amateur photographers: a question about a photo, a project or the site? Use the contact form.',
        'name'         => 'Your name',
        'email'        => 'Your email address',
        'email_help'   => 'Only used to reply to you.',
        'message'      => 'Your message',
        'required'     => 'required',
        'send'         => 'Send message',
        'honeypot'     => 'Leave this field empty',
        'sent_title'   => 'Message sent',
        'sent'         => 'Thank you, we have received your message. We will reply by email.',
        'errors_title' => 'Your message was not sent. Please fix the following:',
        'error_name'   => 'Enter your name (120 characters maximum).',
        'error_email'  => 'Enter a full email address, for example name@example.com.',
        'error_message' => 'Write a message between 10 and 5,000 characters.',
        'error_expired' => 'The form has expired. Check your message, then send it again.',
        'error_rate'   => 'Too many messages were sent from your connection. Try again in an hour.',
        'privacy'      => 'Your details are only used to reply to you and are deleted after 12 months.',
        'privacy_link' => 'Read the privacy policy',
        'direct'       => 'Prefer to write directly?',
    ],

    'about' => [
        'meta_title'  => 'Anaé and Yann, amateur photographers',
        'title'       => 'About us',
        'description' => 'Anaé and Yann, two amateur photographers: who we are and how we take photos.',
    ],
];
