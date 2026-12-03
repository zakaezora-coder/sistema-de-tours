<?php
return [
    'turistas' => [
        'title' => 'Turistas',
        'table' => 'turistas',
        'fields' => [
            'nombre' => ['label' => 'Nombre', 'type' => 'text', 'required' => true, 'maxlength' => 80],
            'apellido' => ['label' => 'Apellido', 'type' => 'text', 'required' => true, 'maxlength' => 80],
            'correo' => ['label' => 'Correo electrónico', 'type' => 'email', 'required' => true, 'maxlength' => 150],
            'telefono' => ['label' => 'Teléfono', 'type' => 'tel', 'required' => true, 'maxlength' => 25],
        ],
    ],
    'visitas' => [
        'title' => 'Visitas y lugares',
        'table' => 'visitas',
        'fields' => [
            'turista_id' => [
                'label' => 'Turista',
                'type' => 'reference',
                'required' => true,
                'source' => 'turistas',
            ],
            'nombre_lugar' => ['label' => 'Lugar', 'type' => 'text', 'required' => true, 'maxlength' => 120],
            'descripcion' => ['label' => 'Descripción', 'type' => 'textarea', 'required' => false],
            'dirs' => ['label' => 'Dirección', 'type' => 'text', 'required' => true, 'maxlength' => 200],
            'fecha' => ['label' => 'Fecha', 'type' => 'date', 'required' => true],
            'hora_inicio' => ['label' => 'Hora de inicio', 'type' => 'time', 'required' => true],
            'hora_fin' => ['label' => 'Hora de fin', 'type' => 'time', 'required' => true],
            'guia_id' => [
                'label' => 'Guía',
                'type' => 'reference',
                'required' => true,
                'source' => 'gia',
            ],
            'precio' => ['label' => 'Precio', 'type' => 'number', 'required' => true, 'step' => '0.01'],
            'estado' => [
                'label' => 'Estado',
                'type' => 'select',
                'required' => true,
                'options' => [
                    'pendiente' => 'Pendiente',
                    'confirmado' => 'Confirmado',
                    'cancelado' => 'Cancelado',
                    'completado' => 'Completado',
                ],
            ],
        ],
    ],
    'gia' => [
        'title' => 'Guías disponibles',
        'table' => 'gia',
        'fields' => [
            'nombre' => ['label' => 'Nombre', 'type' => 'text', 'required' => true, 'maxlength' => 80],
            'apellido' => ['label' => 'Apellido', 'type' => 'text', 'required' => true, 'maxlength' => 80],
            'correo' => ['label' => 'Correo electrónico', 'type' => 'email', 'required' => false, 'maxlength' => 150],
            'telefono' => ['label' => 'Teléfono', 'type' => 'tel', 'required' => false, 'maxlength' => 25],
            'idiomas' => ['label' => 'Idiomas', 'type' => 'text', 'required' => false, 'maxlength' => 150],
            'disponible' => [
                'label' => 'Disponibilidad',
                'type' => 'select',
                'required' => true,
                'options' => [
                    '1' => 'Disponible',
                    '0' => 'No disponible',
                ],
            ],
        ],
    ],
];
