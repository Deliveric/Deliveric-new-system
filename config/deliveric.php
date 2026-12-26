<?php

use App\Models\{Area, Courier, RateList, Role, Shipper, User, Warehouse};

/*
 | Phase 1 resource definitions. One generic CRUD controller renders all of them.
 | Field types: text, email, password, number, textarea, checkbox, select, permissions
 | select options: 'options' => [value => label] or 'model' => [Class, labelColumn, scope?]
 */
return [
    'resources' => [
        'users' => [
            'model' => User::class, 'title' => 'Users', 'single' => 'User', 'with' => ['role'],
            'columns' => ['name', 'email', 'role.name' => 'Role', 'active'],
            'fields' => [
                ['name', 'text', 'rules' => 'required|string|max:120'],
                ['email', 'email', 'rules' => 'required|email|max:190', 'unique' => true],
                ['phone', 'text', 'rules' => 'nullable|string|max:40'],
                ['password', 'password', 'rules' => 'string|min:8', 'required_on_create' => true],
                ['role_id', 'select', 'label' => 'Role', 'model' => [Role::class, 'name'], 'rules' => 'required|exists:roles,id'],
                ['active', 'checkbox', 'default' => true],
            ],
        ],
        'roles' => [
            'model' => Role::class, 'title' => 'Roles', 'single' => 'Role',
            'columns' => ['name'],
            'fields' => [
                ['name', 'text', 'rules' => 'required|string|max:80', 'unique' => true],
                ['permissions', 'permissions', 'rules' => 'nullable|array'],
            ],
        ],
        'warehouses' => [
            'model' => Warehouse::class, 'title' => 'Warehouses', 'single' => 'Warehouse',
            'columns' => ['name', 'address', 'phone', 'active'],
            'fields' => [
                ['name', 'text', 'rules' => 'required|string|max:120', 'unique' => true],
                ['address', 'text', 'rules' => 'nullable|string|max:255'],
                ['phone', 'text', 'rules' => 'nullable|string|max:40'],
                ['active', 'checkbox', 'default' => true],
            ],
        ],
        'areas' => [
            'model' => Area::class, 'title' => 'Areas', 'single' => 'Area', 'search' => ['name', 'governorate', 'city'],
            'columns' => ['governorate', 'city', 'name', 'zone', 'active'],
            'fields' => [
                ['governorate', 'text', 'rules' => 'required|string|max:80'],
                ['city', 'text', 'rules' => 'nullable|string|max:80'],
                ['name', 'text', 'rules' => 'required|string|max:120'],
                ['zone', 'text', 'rules' => 'nullable|string|max:60'],
                ['active', 'checkbox', 'default' => true],
            ],
        ],
        'price_lists' => [
            'model' => RateList::class, 'title' => 'Price lists', 'single' => 'Price list', 'scope' => ['type' => 'price'],
            'rate_items' => true,
            'columns' => ['name', 'default_amount' => 'Default fee', 'default_return_amount' => 'Default return fee'],
            'fields' => [
                ['name', 'text', 'rules' => 'required|string|max:120'],
                ['default_amount', 'number', 'label' => 'Default delivery fee', 'rules' => 'required|numeric|min:0'],
                ['default_return_amount', 'number', 'label' => 'Default return fee', 'rules' => 'required|numeric|min:0'],
                ['included_kg', 'number', 'label' => 'Included weight (kg)', 'rules' => 'required|integer|min:0', 'default' => 5],
                ['overweight_per_kg', 'number', 'label' => 'Overweight fee per extra kg', 'rules' => 'required|numeric|min:0'],
                ['notes', 'textarea', 'rules' => 'nullable|string'],
            ],
        ],
        'commission_lists' => [
            'model' => RateList::class, 'title' => 'Commission lists', 'single' => 'Commission list', 'scope' => ['type' => 'commission'],
            'rate_items' => true,
            'columns' => ['name', 'default_amount' => 'Default commission', 'default_return_amount' => 'Default return commission'],
            'fields' => [
                ['name', 'text', 'rules' => 'required|string|max:120'],
                ['default_amount', 'number', 'label' => 'Default commission (delivered)', 'rules' => 'required|numeric|min:0'],
                ['default_return_amount', 'number', 'label' => 'Default commission (returned)', 'rules' => 'required|numeric|min:0'],
                ['notes', 'textarea', 'rules' => 'nullable|string'],
            ],
        ],
        'shippers' => [
            'model' => Shipper::class, 'title' => 'Shippers', 'single' => 'Shipper', 'with' => ['priceList', 'warehouse'],
            'search' => ['name', 'phone', 'email', 'contact_name'],
            'columns' => ['name', 'phone', 'priceList.name' => 'Price list', 'warehouse.name' => 'Warehouse', 'active'],
            'fields' => [
                ['name', 'text', 'rules' => 'required|string|max:150', 'unique' => true],
                ['contact_name', 'text', 'rules' => 'nullable|string|max:120'],
                ['phone', 'text', 'rules' => 'nullable|string|max:40'],
                ['email', 'email', 'rules' => 'nullable|email|max:190'],
                ['address', 'text', 'rules' => 'nullable|string|max:255'],
                ['area_id', 'select', 'label' => 'Pickup area', 'model' => [Area::class, 'name'], 'rules' => 'nullable|exists:areas,id'],
                ['price_list_id', 'select', 'label' => 'Price list', 'model' => [RateList::class, 'name', ['type' => 'price']], 'rules' => 'nullable|exists:rate_lists,id'],
                ['warehouse_id', 'select', 'label' => 'Warehouse', 'model' => [Warehouse::class, 'name'], 'rules' => 'nullable|exists:warehouses,id'],
                ['active', 'checkbox', 'default' => true],
                ['notes', 'textarea', 'rules' => 'nullable|string'],
            ],
        ],
        'couriers' => [
            'model' => Courier::class, 'title' => 'Couriers', 'single' => 'Courier', 'with' => ['commissionList', 'warehouse'],
            'search' => ['name', 'phone'],
            'columns' => ['name', 'phone', 'warehouse.name' => 'Warehouse', 'commissionList.name' => 'Commission list', 'active'],
            'fields' => [
                ['name', 'text', 'rules' => 'required|string|max:120'],
                ['phone', 'text', 'rules' => 'nullable|string|max:40'],
                ['warehouse_id', 'select', 'label' => 'Warehouse', 'model' => [Warehouse::class, 'name'], 'rules' => 'nullable|exists:warehouses,id'],
                ['commission_list_id', 'select', 'label' => 'Commission list', 'model' => [RateList::class, 'name', ['type' => 'commission']], 'rules' => 'nullable|exists:rate_lists,id'],
                ['active', 'checkbox', 'default' => true],
                ['notes', 'textarea', 'rules' => 'nullable|string'],
            ],
        ],
    ],

    // First admin, created by the seeder
    'admin' => ['email' => env('ADMIN_EMAIL') ?: 'admin@deliveric.local', 'password' => env('ADMIN_PASSWORD')],

    // Menu grouping
    'menu' => [
        'People' => ['users', 'roles'],
        'Network' => ['warehouses', 'areas', 'couriers'],
        'Merchants' => ['shippers', 'price_lists', 'commission_lists'],
    ],
];
