const Ziggy = {
    url: 'http:\/\/localhost',
    port: null,
    defaults: {},
    routes: {
        login: { uri: 'login', methods: ['GET', 'HEAD'] },
        'login.store': { uri: 'login', methods: ['POST'] },
        logout: { uri: 'logout', methods: ['POST'] },
        'password.request': {
            uri: 'forgot-password',
            methods: ['GET', 'HEAD'],
        },
        'password.reset': {
            uri: 'reset-password\/{token}',
            methods: ['GET', 'HEAD'],
            parameters: ['token'],
        },
        'password.email': { uri: 'forgot-password', methods: ['POST'] },
        'password.update': { uri: 'reset-password', methods: ['POST'] },
        register: { uri: 'register', methods: ['GET', 'HEAD'] },
        'register.store': { uri: 'register', methods: ['POST'] },
        'verification.notice': {
            uri: 'email\/verify',
            methods: ['GET', 'HEAD'],
        },
        'verification.verify': {
            uri: 'email\/verify\/{id}\/{hash}',
            methods: ['GET', 'HEAD'],
            parameters: ['id', 'hash'],
        },
        'verification.send': {
            uri: 'email\/verification-notification',
            methods: ['POST'],
        },
        'password.confirm': {
            uri: 'user\/confirm-password',
            methods: ['GET', 'HEAD'],
        },
        'password.confirmation': {
            uri: 'user\/confirmed-password-status',
            methods: ['GET', 'HEAD'],
        },
        'password.confirm.store': {
            uri: 'user\/confirm-password',
            methods: ['POST'],
        },
        'two-factor.login': {
            uri: 'two-factor-challenge',
            methods: ['GET', 'HEAD'],
        },
        'two-factor.login.store': {
            uri: 'two-factor-challenge',
            methods: ['POST'],
        },
        'two-factor.enable': {
            uri: 'user\/two-factor-authentication',
            methods: ['POST'],
        },
        'two-factor.confirm': {
            uri: 'user\/confirmed-two-factor-authentication',
            methods: ['POST'],
        },
        'two-factor.disable': {
            uri: 'user\/two-factor-authentication',
            methods: ['DELETE'],
        },
        'two-factor.qr-code': {
            uri: 'user\/two-factor-qr-code',
            methods: ['GET', 'HEAD'],
        },
        'two-factor.secret-key': {
            uri: 'user\/two-factor-secret-key',
            methods: ['GET', 'HEAD'],
        },
        'two-factor.recovery-codes': {
            uri: 'user\/two-factor-recovery-codes',
            methods: ['GET', 'HEAD'],
        },
        'two-factor.regenerate-recovery-codes': {
            uri: 'user\/two-factor-recovery-codes',
            methods: ['POST'],
        },
        home: { uri: '\/', methods: ['GET', 'HEAD'] },
        shop: { uri: 'shop', methods: ['GET', 'HEAD'] },
        'product.detail': {
            uri: 'product\/{id}',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'product.review.store': {
            uri: 'product\/{id}\/reviews',
            methods: ['POST'],
            parameters: ['id'],
        },
        cart: { uri: 'cart', methods: ['GET', 'HEAD'] },
        checkout: { uri: 'checkout', methods: ['GET', 'HEAD'] },
        'checkout.store': { uri: 'checkout', methods: ['POST'] },
        'checkout.vouchers': {
            uri: 'checkout\/vouchers',
            methods: ['GET', 'HEAD'],
        },
        'checkout.voucher': { uri: 'checkout\/voucher', methods: ['POST'] },
        'checkout.shipping-rates': {
            uri: 'checkout\/shipping-rates',
            methods: ['POST'],
        },
        'checkout.shipper-area': {
            uri: 'checkout\/shipper-area',
            methods: ['GET', 'HEAD'],
        },
        'checkout.resolve-skus': {
            uri: 'checkout\/resolve-skus',
            methods: ['POST'],
        },
        'cart.sync-stock': { uri: 'cart\/sync-stock', methods: ['POST'] },
        'orders.show-user': {
            uri: 'order\/{orderNumber}',
            methods: ['GET', 'HEAD'],
            parameters: ['orderNumber'],
        },
        'orders.invoice-user': {
            uri: 'order\/{orderNumber}\/invoice',
            methods: ['GET', 'HEAD'],
            parameters: ['orderNumber'],
        },
        'orders.upload-proof': {
            uri: 'order\/{orderNumber}\/payment-proof',
            methods: ['POST'],
            parameters: ['orderNumber'],
        },
        'orders.sync-tracking': {
            uri: 'order\/{orderNumber}\/sync-tracking',
            methods: ['POST'],
            parameters: ['orderNumber'],
        },
        'orders.renew-payment': {
            uri: 'order\/{orderNumber}\/renew-payment',
            methods: ['POST'],
            parameters: ['orderNumber'],
        },
        'orders.check-payment': {
            uri: 'order\/{orderNumber}\/check-payment',
            methods: ['POST'],
            parameters: ['orderNumber'],
        },
        'orders.change-payment': {
            uri: 'order\/{orderNumber}\/change-payment',
            methods: ['POST'],
            parameters: ['orderNumber'],
        },
        'order.review.store': {
            uri: 'order\/{orderNumber}\/reviews',
            methods: ['POST'],
            parameters: ['orderNumber'],
        },
        'orders.qr-image': {
            uri: 'order\/{orderNumber}\/qr-image',
            methods: ['GET', 'HEAD'],
            parameters: ['orderNumber'],
        },
        'webhooks.midtrans': { uri: 'webhooks\/midtrans', methods: ['POST'] },
        'webhooks.shipper': { uri: 'webhooks\/shipper', methods: ['POST'] },
        'region.provinces': {
            uri: 'api\/region\/provinces',
            methods: ['GET', 'HEAD'],
        },
        'region.regencies': {
            uri: 'api\/region\/regencies\/{provinceCode}',
            methods: ['GET', 'HEAD'],
            parameters: ['provinceCode'],
        },
        'region.districts': {
            uri: 'api\/region\/districts\/{regencyCode}',
            methods: ['GET', 'HEAD'],
            parameters: ['regencyCode'],
        },
        'region.villages': {
            uri: 'api\/region\/villages\/{districtCode}',
            methods: ['GET', 'HEAD'],
            parameters: ['districtCode'],
        },
        'region.search-regencies': {
            uri: 'api\/region\/search-regencies',
            methods: ['GET', 'HEAD'],
        },
        blog: { uri: 'blog', methods: ['GET', 'HEAD'] },
        'blog.detail': {
            uri: 'blog\/{slug}',
            methods: ['GET', 'HEAD'],
            parameters: ['slug'],
        },
        contact: { uri: 'contact', methods: ['GET', 'HEAD'] },
        'pc-builder': { uri: 'pc-builder', methods: ['GET', 'HEAD'] },
        wishlist: { uri: 'wishlist', methods: ['GET', 'HEAD'] },
        'track-order': { uri: 'track-order', methods: ['GET', 'HEAD'] },
        'event.show': {
            uri: 'event\/{slug}',
            methods: ['GET', 'HEAD'],
            parameters: ['slug'],
        },
        'careers.index': { uri: 'careers', methods: ['GET', 'HEAD'] },
        'careers.apply': {
            uri: 'careers\/{id}\/apply',
            methods: ['POST'],
            parameters: ['id'],
        },
        'account.profile': { uri: 'account', methods: ['GET', 'HEAD'] },
        'account.profile.update': { uri: 'account', methods: ['PATCH'] },
        'account.profile.password': {
            uri: 'account\/password',
            methods: ['PUT'],
        },
        'account.addresses.store': {
            uri: 'account\/addresses',
            methods: ['POST'],
        },
        'account.addresses.update': {
            uri: 'account\/addresses\/{address}',
            methods: ['PUT'],
            parameters: ['address'],
            bindings: { address: 'id' },
        },
        'account.addresses.destroy': {
            uri: 'account\/addresses\/{address}',
            methods: ['DELETE'],
            parameters: ['address'],
            bindings: { address: 'id' },
        },
        'account.addresses.set-default': {
            uri: 'account\/addresses\/{address}\/default',
            methods: ['PATCH'],
            parameters: ['address'],
            bindings: { address: 'id' },
        },
        'orders.user-index': { uri: 'my-orders', methods: ['GET', 'HEAD'] },
        'points.index': { uri: 'my-points', methods: ['GET', 'HEAD'] },
        dashboard: { uri: 'dashboard', methods: ['GET', 'HEAD'] },
        'ai.chat': { uri: 'ai\/chat', methods: ['POST'] },
        'ai.chat.execute': { uri: 'ai\/chat\/execute', methods: ['POST'] },
        'users.index': { uri: 'users', methods: ['GET', 'HEAD'] },
        'users.create': { uri: 'users\/create', methods: ['GET', 'HEAD'] },
        'users.store': { uri: 'users', methods: ['POST'] },
        'users.show': {
            uri: 'users\/{user}',
            methods: ['GET', 'HEAD'],
            parameters: ['user'],
        },
        'users.edit': {
            uri: 'users\/{user}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['user'],
        },
        'users.update': {
            uri: 'users\/{user}',
            methods: ['PUT', 'PATCH'],
            parameters: ['user'],
        },
        'users.destroy': {
            uri: 'users\/{user}',
            methods: ['DELETE'],
            parameters: ['user'],
        },
        'users.toggle-active': {
            uri: 'users\/{user}\/toggle-active',
            methods: ['PATCH'],
            parameters: ['user'],
        },
        'roles.index': { uri: 'roles', methods: ['GET', 'HEAD'] },
        'roles.create': { uri: 'roles\/create', methods: ['GET', 'HEAD'] },
        'roles.store': { uri: 'roles', methods: ['POST'] },
        'roles.show': {
            uri: 'roles\/{role}',
            methods: ['GET', 'HEAD'],
            parameters: ['role'],
        },
        'roles.edit': {
            uri: 'roles\/{role}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['role'],
            bindings: { role: 'id' },
        },
        'roles.update': {
            uri: 'roles\/{role}',
            methods: ['PUT', 'PATCH'],
            parameters: ['role'],
        },
        'roles.destroy': {
            uri: 'roles\/{role}',
            methods: ['DELETE'],
            parameters: ['role'],
        },
        'permissions.index': { uri: 'permissions', methods: ['GET', 'HEAD'] },
        'permissions.create': {
            uri: 'permissions\/create',
            methods: ['GET', 'HEAD'],
        },
        'permissions.store': { uri: 'permissions', methods: ['POST'] },
        'permissions.show': {
            uri: 'permissions\/{permission}',
            methods: ['GET', 'HEAD'],
            parameters: ['permission'],
        },
        'permissions.edit': {
            uri: 'permissions\/{permission}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['permission'],
        },
        'permissions.update': {
            uri: 'permissions\/{permission}',
            methods: ['PUT', 'PATCH'],
            parameters: ['permission'],
        },
        'permissions.destroy': {
            uri: 'permissions\/{permission}',
            methods: ['DELETE'],
            parameters: ['permission'],
        },
        'activity-logs.index': {
            uri: 'activity-logs',
            methods: ['GET', 'HEAD'],
        },
        'ip-blacklists.index': {
            uri: 'ip-blacklists',
            methods: ['GET', 'HEAD'],
        },
        'ip-blacklists.store': { uri: 'ip-blacklists', methods: ['POST'] },
        'ip-blacklists.update': {
            uri: 'ip-blacklists\/{ip_blacklist}',
            methods: ['PUT', 'PATCH'],
            parameters: ['ip_blacklist'],
        },
        'ip-blacklists.destroy': {
            uri: 'ip-blacklists\/{ip_blacklist}',
            methods: ['DELETE'],
            parameters: ['ip_blacklist'],
        },
        'ip-blacklists.toggle-active': {
            uri: 'ip-blacklists\/{ip_blacklist}\/toggle-active',
            methods: ['PATCH'],
            parameters: ['ip_blacklist'],
        },
        'error-logs.index': { uri: 'error-logs', methods: ['GET', 'HEAD'] },
        'master.categories.index': {
            uri: 'master\/categories',
            methods: ['GET', 'HEAD'],
        },
        'master.categories.create': {
            uri: 'master\/categories\/create',
            methods: ['GET', 'HEAD'],
        },
        'master.categories.store': {
            uri: 'master\/categories',
            methods: ['POST'],
        },
        'master.categories.show': {
            uri: 'master\/categories\/{category}',
            methods: ['GET', 'HEAD'],
            parameters: ['category'],
        },
        'master.categories.edit': {
            uri: 'master\/categories\/{category}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['category'],
        },
        'master.categories.update': {
            uri: 'master\/categories\/{category}',
            methods: ['PUT', 'PATCH'],
            parameters: ['category'],
        },
        'master.categories.destroy': {
            uri: 'master\/categories\/{category}',
            methods: ['DELETE'],
            parameters: ['category'],
        },
        'master.products.import.template-combined': {
            uri: 'master\/products\/import\/template-combined',
            methods: ['GET', 'HEAD'],
        },
        'master.products.import.template-parent': {
            uri: 'master\/products\/import\/template-parent',
            methods: ['GET', 'HEAD'],
        },
        'master.products.import.template-sku': {
            uri: 'master\/products\/import\/template-sku',
            methods: ['GET', 'HEAD'],
        },
        'master.products.export.prices': {
            uri: 'master\/products\/export\/prices',
            methods: ['GET', 'HEAD'],
        },
        'master.products.import.combined': {
            uri: 'master\/products\/import\/combined',
            methods: ['POST'],
        },
        'master.products.import.parent': {
            uri: 'master\/products\/import\/parent',
            methods: ['POST'],
        },
        'master.products.import.sku': {
            uri: 'master\/products\/import\/sku',
            methods: ['POST'],
        },
        'master.products.import.prices': {
            uri: 'master\/products\/import\/prices',
            methods: ['POST'],
        },
        'master.products.import.status': {
            uri: 'master\/products\/import\/status\/{id}',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'master.products.bulk-skus': {
            uri: 'master\/products\/bulk-skus',
            methods: ['GET', 'HEAD'],
        },
        'master.products.bulk-skus-update': {
            uri: 'master\/products\/bulk-skus',
            methods: ['PATCH'],
        },
        'master.products.bulk-destroy': {
            uri: 'master\/products\/bulk-destroy',
            methods: ['DELETE'],
        },
        'master.products.bulk-toggle-status': {
            uri: 'master\/products\/bulk-toggle-status',
            methods: ['PATCH'],
        },
        'master.products.bulk-update': {
            uri: 'master\/products\/bulk-update',
            methods: ['PATCH'],
        },
        'master.products.bulk-edit': {
            uri: 'master\/products\/bulk-edit',
            methods: ['GET', 'HEAD'],
        },
        'master.products.images.delete': {
            uri: 'master\/products\/images\/{image}',
            methods: ['DELETE'],
            parameters: ['image'],
        },
        'master.products.images.add': {
            uri: 'master\/products\/{product}\/images',
            methods: ['POST'],
            parameters: ['product'],
            bindings: { product: 'id' },
        },
        'master.products.toggle-status': {
            uri: 'master\/products\/{product}\/toggle-status',
            methods: ['PATCH'],
            parameters: ['product'],
        },
        'master.products.index': {
            uri: 'master\/products',
            methods: ['GET', 'HEAD'],
        },
        'master.products.create': {
            uri: 'master\/products\/create',
            methods: ['GET', 'HEAD'],
        },
        'master.products.store': { uri: 'master\/products', methods: ['POST'] },
        'master.products.show': {
            uri: 'master\/products\/{product}',
            methods: ['GET', 'HEAD'],
            parameters: ['product'],
        },
        'master.products.edit': {
            uri: 'master\/products\/{product}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['product'],
        },
        'master.products.update': {
            uri: 'master\/products\/{product}',
            methods: ['PUT', 'PATCH'],
            parameters: ['product'],
        },
        'master.products.destroy': {
            uri: 'master\/products\/{product}',
            methods: ['DELETE'],
            parameters: ['product'],
        },
        'master.brands.index': {
            uri: 'master\/brands',
            methods: ['GET', 'HEAD'],
        },
        'master.brands.create': {
            uri: 'master\/brands\/create',
            methods: ['GET', 'HEAD'],
        },
        'master.brands.store': { uri: 'master\/brands', methods: ['POST'] },
        'master.brands.show': {
            uri: 'master\/brands\/{brand}',
            methods: ['GET', 'HEAD'],
            parameters: ['brand'],
        },
        'master.brands.edit': {
            uri: 'master\/brands\/{brand}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['brand'],
        },
        'master.brands.update': {
            uri: 'master\/brands\/{brand}',
            methods: ['PUT', 'PATCH'],
            parameters: ['brand'],
        },
        'master.brands.destroy': {
            uri: 'master\/brands\/{brand}',
            methods: ['DELETE'],
            parameters: ['brand'],
        },
        'master.reviews.index': {
            uri: 'master\/reviews',
            methods: ['GET', 'HEAD'],
        },
        'master.reviews.toggle-auto-approve': {
            uri: 'master\/reviews\/settings\/auto-approve',
            methods: ['PATCH'],
        },
        'master.reviews.bulk-approve': {
            uri: 'master\/reviews\/bulk-approve',
            methods: ['POST'],
        },
        'master.reviews.bulk-destroy': {
            uri: 'master\/reviews\/bulk-destroy',
            methods: ['DELETE'],
        },
        'master.reviews.approve': {
            uri: 'master\/reviews\/{id}\/approve',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'master.reviews.destroy': {
            uri: 'master\/reviews\/{id}',
            methods: ['DELETE'],
            parameters: ['id'],
        },
        'master.pc-packages.index': {
            uri: 'master\/pc-packages',
            methods: ['GET', 'HEAD'],
        },
        'master.pc-packages.create': {
            uri: 'master\/pc-packages\/create',
            methods: ['GET', 'HEAD'],
        },
        'master.pc-packages.store': {
            uri: 'master\/pc-packages',
            methods: ['POST'],
        },
        'master.pc-packages.edit': {
            uri: 'master\/pc-packages\/{pc_package}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['pc_package'],
        },
        'master.pc-packages.update': {
            uri: 'master\/pc-packages\/{pc_package}',
            methods: ['PUT', 'PATCH'],
            parameters: ['pc_package'],
        },
        'master.pc-packages.destroy': {
            uri: 'master\/pc-packages\/{pc_package}',
            methods: ['DELETE'],
            parameters: ['pc_package'],
        },
        'master.pc-compatibility.index': {
            uri: 'master\/pc-compatibility',
            methods: ['GET', 'HEAD'],
        },
        'master.pc-compatibility.create': {
            uri: 'master\/pc-compatibility\/create',
            methods: ['GET', 'HEAD'],
        },
        'master.pc-compatibility.store': {
            uri: 'master\/pc-compatibility',
            methods: ['POST'],
        },
        'master.pc-compatibility.edit': {
            uri: 'master\/pc-compatibility\/{pcCompatibility}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['pcCompatibility'],
            bindings: { pcCompatibility: 'id' },
        },
        'master.pc-compatibility.update': {
            uri: 'master\/pc-compatibility\/{pcCompatibility}',
            methods: ['PUT', 'PATCH'],
            parameters: ['pcCompatibility'],
            bindings: { pcCompatibility: 'id' },
        },
        'master.pc-compatibility.destroy': {
            uri: 'master\/pc-compatibility\/{pcCompatibility}',
            methods: ['DELETE'],
            parameters: ['pcCompatibility'],
            bindings: { pcCompatibility: 'id' },
        },
        'discounts.index': { uri: 'discounts', methods: ['GET', 'HEAD'] },
        'discounts.create': {
            uri: 'discounts\/create',
            methods: ['GET', 'HEAD'],
        },
        'discounts.store': { uri: 'discounts', methods: ['POST'] },
        'discounts.show': {
            uri: 'discounts\/{discount}',
            methods: ['GET', 'HEAD'],
            parameters: ['discount'],
        },
        'discounts.edit': {
            uri: 'discounts\/{discount}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['discount'],
        },
        'discounts.update': {
            uri: 'discounts\/{discount}',
            methods: ['PUT', 'PATCH'],
            parameters: ['discount'],
        },
        'discounts.destroy': {
            uri: 'discounts\/{discount}',
            methods: ['DELETE'],
            parameters: ['discount'],
        },
        'transactions.vouchers.bulk-store': {
            uri: 'transactions\/vouchers\/bulk',
            methods: ['POST'],
        },
        'transactions.vouchers.toggle-active': {
            uri: 'transactions\/vouchers\/{voucher}\/toggle-active',
            methods: ['PATCH'],
            parameters: ['voucher'],
            bindings: { voucher: 'id' },
        },
        'transactions.vouchers.index': {
            uri: 'transactions\/vouchers',
            methods: ['GET', 'HEAD'],
        },
        'transactions.vouchers.create': {
            uri: 'transactions\/vouchers\/create',
            methods: ['GET', 'HEAD'],
        },
        'transactions.vouchers.store': {
            uri: 'transactions\/vouchers',
            methods: ['POST'],
        },
        'transactions.vouchers.show': {
            uri: 'transactions\/vouchers\/{voucher}',
            methods: ['GET', 'HEAD'],
            parameters: ['voucher'],
        },
        'transactions.vouchers.edit': {
            uri: 'transactions\/vouchers\/{voucher}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['voucher'],
            bindings: { voucher: 'id' },
        },
        'transactions.vouchers.update': {
            uri: 'transactions\/vouchers\/{voucher}',
            methods: ['PUT', 'PATCH'],
            parameters: ['voucher'],
            bindings: { voucher: 'id' },
        },
        'transactions.vouchers.destroy': {
            uri: 'transactions\/vouchers\/{voucher}',
            methods: ['DELETE'],
            parameters: ['voucher'],
            bindings: { voucher: 'id' },
        },
        'transactions.orders.index': {
            uri: 'transactions\/orders',
            methods: ['GET', 'HEAD'],
        },
        'transactions.orders.create': {
            uri: 'transactions\/orders\/create',
            methods: ['GET', 'HEAD'],
        },
        'transactions.orders.store': {
            uri: 'transactions\/orders',
            methods: ['POST'],
        },
        'transactions.orders.search-products': {
            uri: 'transactions\/orders\/search-products',
            methods: ['GET', 'HEAD'],
        },
        'transactions.orders.search-customers': {
            uri: 'transactions\/orders\/search-customers',
            methods: ['GET', 'HEAD'],
        },
        'transactions.orders.apply-voucher': {
            uri: 'transactions\/orders\/apply-voucher',
            methods: ['POST'],
        },
        'transactions.orders.update-status': {
            uri: 'transactions\/orders\/{id}\/status',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'transactions.orders.bulk-status': {
            uri: 'transactions\/orders\/bulk-status',
            methods: ['POST'],
        },
        'transactions.orders.update-shipping': {
            uri: 'transactions\/orders\/{id}\/shipping',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'transactions.orders.create-shipper': {
            uri: 'transactions\/orders\/{id}\/create-shipper',
            methods: ['POST'],
            parameters: ['id'],
        },
        'transactions.orders.sync-shipper': {
            uri: 'transactions\/orders\/{id}\/sync-shipper',
            methods: ['POST'],
            parameters: ['id'],
        },
        'transactions.orders.pickup-timeslots': {
            uri: 'transactions\/orders\/{id}\/pickup-timeslots',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'transactions.orders.request-pickup': {
            uri: 'transactions\/orders\/{id}\/request-pickup',
            methods: ['POST'],
            parameters: ['id'],
        },
        'transactions.orders.bulk-pickup': {
            uri: 'transactions\/orders\/bulk-pickup',
            methods: ['POST'],
        },
        'transactions.orders.invoice': {
            uri: 'transactions\/orders\/{id}\/invoice',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'transactions.orders.receipt': {
            uri: 'transactions\/orders\/{id}\/receipt',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'transactions.orders.shipper-label': {
            uri: 'transactions\/orders\/{id}\/shipper-label',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'transactions.orders.show': {
            uri: 'transactions\/orders\/{id}',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'reports.orders': { uri: 'reports\/orders', methods: ['GET', 'HEAD'] },
        'reports.orders.export': {
            uri: 'reports\/orders\/export',
            methods: ['GET', 'HEAD'],
        },
        'reports.products': {
            uri: 'reports\/products',
            methods: ['GET', 'HEAD'],
        },
        'reports.products.export': {
            uri: 'reports\/products\/export',
            methods: ['GET', 'HEAD'],
        },
        'reports.vouchers': {
            uri: 'reports\/vouchers',
            methods: ['GET', 'HEAD'],
        },
        'reports.vouchers.export': {
            uri: 'reports\/vouchers\/export',
            methods: ['GET', 'HEAD'],
        },
        'reports.points': { uri: 'reports\/points', methods: ['GET', 'HEAD'] },
        'reports.points.export': {
            uri: 'reports\/points\/export',
            methods: ['GET', 'HEAD'],
        },
        'reports.sales': { uri: 'reports\/sales', methods: ['GET', 'HEAD'] },
        'reports.sales.export': {
            uri: 'reports\/sales\/export',
            methods: ['GET', 'HEAD'],
        },
        'reports.stock': { uri: 'reports\/stock', methods: ['GET', 'HEAD'] },
        'reports.stock.export': {
            uri: 'reports\/stock\/export',
            methods: ['GET', 'HEAD'],
        },
        'reports.applications': {
            uri: 'reports\/applications',
            methods: ['GET', 'HEAD'],
        },
        'reports.applications.export': {
            uri: 'reports\/applications\/export',
            methods: ['GET', 'HEAD'],
        },
        'reports.reviews': {
            uri: 'reports\/reviews',
            methods: ['GET', 'HEAD'],
        },
        'reports.reviews.export': {
            uri: 'reports\/reviews\/export',
            methods: ['GET', 'HEAD'],
        },
        'reports.finance.discounts': {
            uri: 'reports\/finance\/discounts',
            methods: ['GET', 'HEAD'],
        },
        'reports.finance.midtrans': {
            uri: 'reports\/finance\/midtrans',
            methods: ['GET', 'HEAD'],
        },
        'reports.finance.shipper': {
            uri: 'reports\/finance\/shipper',
            methods: ['GET', 'HEAD'],
        },
        'reports.finance.fee-toko': {
            uri: 'reports\/finance\/fee-toko',
            methods: ['GET', 'HEAD'],
        },
        'reports.finance.affiliate': {
            uri: 'reports\/finance\/affiliate',
            methods: ['GET', 'HEAD'],
        },
        'reports.finance.clipper': {
            uri: 'reports\/finance\/clipper',
            methods: ['GET', 'HEAD'],
        },
        'reports.finance.export': {
            uri: 'reports\/finance\/{type}\/export',
            methods: ['GET', 'HEAD'],
            parameters: ['type'],
        },
        'admin-settings.profile.index': {
            uri: 'settings\/profile',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.profile.update': {
            uri: 'settings\/profile',
            methods: ['PUT'],
        },
        'admin-settings.shipping.index': {
            uri: 'settings\/shipping',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.shipping.update': {
            uri: 'settings\/shipping',
            methods: ['PUT'],
        },
        'admin-settings.shipping.search-area': {
            uri: 'settings\/shipping\/search-area',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.shipping.test-connection': {
            uri: 'settings\/shipping\/test-connection',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.payment.index': {
            uri: 'settings\/payment',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.payment.update': {
            uri: 'settings\/payment',
            methods: ['PUT'],
        },
        'admin-settings.payment.test-midtrans': {
            uri: 'settings\/payment\/test-midtrans',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.career.index': {
            uri: 'settings\/career',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.career.update': {
            uri: 'settings\/career',
            methods: ['PUT'],
        },
        'finance.dashboard': { uri: 'finance', methods: ['GET', 'HEAD'] },
        'finance.kpis': { uri: 'finance\/kpis', methods: ['GET', 'HEAD'] },
        'finance.monthly': {
            uri: 'finance\/monthly',
            methods: ['GET', 'HEAD'],
        },
        'finance.report.vouchers': {
            uri: 'finance\/report\/vouchers',
            methods: ['GET', 'HEAD'],
        },
        'finance.report.discounts': {
            uri: 'finance\/report\/discounts',
            methods: ['GET', 'HEAD'],
        },
        'finance.report.midtrans': {
            uri: 'finance\/report\/midtrans',
            methods: ['GET', 'HEAD'],
        },
        'finance.report.shipper': {
            uri: 'finance\/report\/shipper',
            methods: ['GET', 'HEAD'],
        },
        'finance.report.fee-toko': {
            uri: 'finance\/report\/fee-toko',
            methods: ['GET', 'HEAD'],
        },
        'finance.report.affiliate': {
            uri: 'finance\/report\/affiliate',
            methods: ['GET', 'HEAD'],
        },
        'finance.report.clipper': {
            uri: 'finance\/report\/clipper',
            methods: ['GET', 'HEAD'],
        },
        'finance.report.export': {
            uri: 'finance\/report\/{type}\/export',
            methods: ['GET', 'HEAD'],
            parameters: ['type'],
        },
        'admin-settings.chat-ai.index': {
            uri: 'settings\/chat-ai',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.chat-ai.update': {
            uri: 'settings\/chat-ai',
            methods: ['PUT'],
        },
        'admin-settings.chat-ai.test': {
            uri: 'settings\/chat-ai\/test',
            methods: ['POST'],
        },
        'careers.job-categories.index': {
            uri: 'careers\/job-categories',
            methods: ['GET', 'HEAD'],
        },
        'careers.job-categories.store': {
            uri: 'careers\/job-categories',
            methods: ['POST'],
        },
        'careers.job-categories.update': {
            uri: 'careers\/job-categories\/{job_category}',
            methods: ['PUT', 'PATCH'],
            parameters: ['job_category'],
        },
        'careers.job-categories.destroy': {
            uri: 'careers\/job-categories\/{job_category}',
            methods: ['DELETE'],
            parameters: ['job_category'],
        },
        'careers.job-postings.index': {
            uri: 'careers\/job-postings',
            methods: ['GET', 'HEAD'],
        },
        'careers.job-postings.create': {
            uri: 'careers\/job-postings\/create',
            methods: ['GET', 'HEAD'],
        },
        'careers.job-postings.store': {
            uri: 'careers\/job-postings',
            methods: ['POST'],
        },
        'careers.job-postings.edit': {
            uri: 'careers\/job-postings\/{job_posting}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['job_posting'],
        },
        'careers.job-postings.update': {
            uri: 'careers\/job-postings\/{job_posting}',
            methods: ['PUT', 'PATCH'],
            parameters: ['job_posting'],
        },
        'careers.job-postings.destroy': {
            uri: 'careers\/job-postings\/{job_posting}',
            methods: ['DELETE'],
            parameters: ['job_posting'],
        },
        'careers.job-applications.bulk-status': {
            uri: 'careers\/job-applications\/bulk-status',
            methods: ['POST'],
        },
        'careers.job-applications.index': {
            uri: 'careers\/job-applications',
            methods: ['GET', 'HEAD'],
        },
        'careers.job-applications.show': {
            uri: 'careers\/job-applications\/{job_application}',
            methods: ['GET', 'HEAD'],
            parameters: ['job_application'],
        },
        'careers.job-applications.update': {
            uri: 'careers\/job-applications\/{job_application}',
            methods: ['PUT', 'PATCH'],
            parameters: ['job_application'],
        },
        'careers.job-applications.destroy': {
            uri: 'careers\/job-applications\/{job_application}',
            methods: ['DELETE'],
            parameters: ['job_application'],
        },
        'blogs.posts.index': { uri: 'blogs\/posts', methods: ['GET', 'HEAD'] },
        'blogs.posts.create': {
            uri: 'blogs\/posts\/create',
            methods: ['GET', 'HEAD'],
        },
        'blogs.posts.store': { uri: 'blogs\/posts', methods: ['POST'] },
        'blogs.posts.edit': {
            uri: 'blogs\/posts\/{post}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['post'],
        },
        'blogs.posts.update': {
            uri: 'blogs\/posts\/{post}',
            methods: ['PUT', 'PATCH'],
            parameters: ['post'],
        },
        'blogs.posts.destroy': {
            uri: 'blogs\/posts\/{post}',
            methods: ['DELETE'],
            parameters: ['post'],
        },
        'blogs.categories.index': {
            uri: 'blogs\/categories',
            methods: ['GET', 'HEAD'],
        },
        'blogs.categories.store': {
            uri: 'blogs\/categories',
            methods: ['POST'],
        },
        'blogs.categories.update': {
            uri: 'blogs\/categories\/{category}',
            methods: ['PUT', 'PATCH'],
            parameters: ['category'],
        },
        'blogs.categories.destroy': {
            uri: 'blogs\/categories\/{category}',
            methods: ['DELETE'],
            parameters: ['category'],
        },
        'blogs.tags.index': { uri: 'blogs\/tags', methods: ['GET', 'HEAD'] },
        'blogs.tags.store': { uri: 'blogs\/tags', methods: ['POST'] },
        'blogs.tags.update': {
            uri: 'blogs\/tags\/{tag}',
            methods: ['PUT', 'PATCH'],
            parameters: ['tag'],
        },
        'blogs.tags.destroy': {
            uri: 'blogs\/tags\/{tag}',
            methods: ['DELETE'],
            parameters: ['tag'],
        },
        'blogs.upload-image': { uri: 'blogs\/upload-image', methods: ['POST'] },
        'landingpage.header.index': {
            uri: 'landingpage\/header',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.header.update': {
            uri: 'landingpage\/header',
            methods: ['PUT'],
        },
        'landingpage.gaming-pc.index': {
            uri: 'landingpage\/gaming-pc',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.gaming-pc.update': {
            uri: 'landingpage\/gaming-pc',
            methods: ['PUT'],
        },
        'landingpage.searching-category.index': {
            uri: 'landingpage\/searching-category',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.searching-category.update': {
            uri: 'landingpage\/searching-category',
            methods: ['PUT'],
        },
        'landingpage.featured-section.index': {
            uri: 'landingpage\/featured-section',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.featured-section.update': {
            uri: 'landingpage\/featured-section',
            methods: ['PUT'],
        },
        'landingpage.why-choose-us.index': {
            uri: 'landingpage\/why-choose-us',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.why-choose-us.update': {
            uri: 'landingpage\/why-choose-us',
            methods: ['PUT'],
        },
        'landingpage.testimonial.index': {
            uri: 'landingpage\/testimonial',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.testimonial.update': {
            uri: 'landingpage\/testimonial',
            methods: ['PUT'],
        },
        'landingpage.footer.index': {
            uri: 'landingpage\/footer',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.footer.update': {
            uri: 'landingpage\/footer',
            methods: ['PUT'],
        },
        'landingpage.partner-brand.index': {
            uri: 'landingpage\/partner-brand',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.partner-brand.create': {
            uri: 'landingpage\/partner-brand\/create',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.partner-brand.store': {
            uri: 'landingpage\/partner-brand',
            methods: ['POST'],
        },
        'landingpage.partner-brand.show': {
            uri: 'landingpage\/partner-brand\/{partner_brand}',
            methods: ['GET', 'HEAD'],
            parameters: ['partner_brand'],
        },
        'landingpage.partner-brand.edit': {
            uri: 'landingpage\/partner-brand\/{partner_brand}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['partner_brand'],
        },
        'landingpage.partner-brand.update': {
            uri: 'landingpage\/partner-brand\/{partner_brand}',
            methods: ['PUT', 'PATCH'],
            parameters: ['partner_brand'],
        },
        'landingpage.partner-brand.destroy': {
            uri: 'landingpage\/partner-brand\/{partner_brand}',
            methods: ['DELETE'],
            parameters: ['partner_brand'],
        },
        'landingpage.help-support.index': {
            uri: 'landingpage\/help-support',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.help-support.update': {
            uri: 'landingpage\/help-support',
            methods: ['PUT'],
        },
        'landingpage.events.index': {
            uri: 'landingpage\/events',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.events.create': {
            uri: 'landingpage\/events\/create',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.events.store': {
            uri: 'landingpage\/events',
            methods: ['POST'],
        },
        'landingpage.events.edit': {
            uri: 'landingpage\/events\/{event}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['event'],
        },
        'landingpage.events.update': {
            uri: 'landingpage\/events\/{event}',
            methods: ['PUT', 'PATCH'],
            parameters: ['event'],
        },
        'landingpage.events.destroy': {
            uri: 'landingpage\/events\/{event}',
            methods: ['DELETE'],
            parameters: ['event'],
        },
        'landingpage.affiliate.index': {
            uri: 'landingpage\/affiliate',
            methods: ['GET', 'HEAD'],
        },
        'landingpage.affiliate.update': {
            uri: 'landingpage\/affiliate',
            methods: ['PUT'],
        },
        'affiliates.index': { uri: 'affiliates', methods: ['GET', 'HEAD'] },
        'affiliates.show': {
            uri: 'affiliates\/{id}',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'affiliates.approve': {
            uri: 'affiliates\/{id}\/approve',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliates.suspend': {
            uri: 'affiliates\/{id}\/suspend',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliate-commission-rules.index': {
            uri: 'affiliate-commission-rules',
            methods: ['GET', 'HEAD'],
        },
        'affiliate-commission-rules.create': {
            uri: 'affiliate-commission-rules\/create',
            methods: ['GET', 'HEAD'],
        },
        'affiliate-commission-rules.store': {
            uri: 'affiliate-commission-rules',
            methods: ['POST'],
        },
        'affiliate-commission-rules.edit': {
            uri: 'affiliate-commission-rules\/{id}\/edit',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'affiliate-commission-rules.update': {
            uri: 'affiliate-commission-rules\/{id}',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliate-commission-rules.destroy': {
            uri: 'affiliate-commission-rules\/{id}',
            methods: ['DELETE'],
            parameters: ['id'],
        },
        'affiliate-commission-rules.toggle': {
            uri: 'affiliate-commission-rules\/{id}\/toggle',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliate-commissions.index': {
            uri: 'affiliate-commissions',
            methods: ['GET', 'HEAD'],
        },
        'affiliate-commissions.show': {
            uri: 'affiliate-commissions\/{id}',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'affiliate-commissions.bulk-approve': {
            uri: 'affiliate-commissions\/bulk-approve',
            methods: ['POST'],
        },
        'affiliate-commissions.approve': {
            uri: 'affiliate-commissions\/{id}\/approve',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliate-commissions.mark-paid': {
            uri: 'affiliate-commissions\/{id}\/mark-paid',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliate-commissions.cancel': {
            uri: 'affiliate-commissions\/{id}\/cancel',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliate-withdrawals.index': {
            uri: 'affiliate-withdrawals',
            methods: ['GET', 'HEAD'],
        },
        'affiliate-withdrawals.show': {
            uri: 'affiliate-withdrawals\/{id}',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'affiliate-withdrawals.approve': {
            uri: 'affiliate-withdrawals\/{id}\/approve',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliate-withdrawals.reject': {
            uri: 'affiliate-withdrawals\/{id}\/reject',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliate-withdrawals.mark-paid': {
            uri: 'affiliate-withdrawals\/{id}\/mark-paid',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'clipper-jobs.index': { uri: 'clipper-jobs', methods: ['GET', 'HEAD'] },
        'clipper-jobs.store': { uri: 'clipper-jobs', methods: ['POST'] },
        'clipper-jobs.update': {
            uri: 'clipper-jobs\/{id}',
            methods: ['PUT'],
            parameters: ['id'],
        },
        'clipper-jobs.destroy': {
            uri: 'clipper-jobs\/{id}',
            methods: ['DELETE'],
            parameters: ['id'],
        },
        'clipper.index': { uri: 'clipper', methods: ['GET', 'HEAD'] },
        'clipper.show': {
            uri: 'clipper\/{id}',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'clipper.fetch-views': {
            uri: 'clipper\/{id}\/fetch-views',
            methods: ['POST'],
            parameters: ['id'],
        },
        'clipper.recheck-safety': {
            uri: 'clipper\/{id}\/recheck-safety',
            methods: ['POST'],
            parameters: ['id'],
        },
        'clipper.update-views': {
            uri: 'clipper\/{id}\/update-views',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'clipper.approve': {
            uri: 'clipper\/{id}\/approve',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'clipper.reject': {
            uri: 'clipper\/{id}\/reject',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'clipper.flag': {
            uri: 'clipper\/{id}\/flag',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'clipper.mark-paid': {
            uri: 'clipper\/{id}\/mark-paid',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'admin-settings.affiliate.index': {
            uri: 'settings\/affiliate',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.affiliate.update': {
            uri: 'settings\/affiliate',
            methods: ['PUT'],
        },
        'admin-settings.affiliate.sku-rates.store': {
            uri: 'settings\/affiliate\/sku-rates',
            methods: ['POST'],
        },
        'admin-settings.affiliate.sku-rates.bulk': {
            uri: 'settings\/affiliate\/sku-rates\/bulk',
            methods: ['POST'],
        },
        'admin-settings.affiliate.sku-rates.destroy': {
            uri: 'settings\/affiliate\/sku-rates\/{skuCode}',
            methods: ['DELETE'],
            parameters: ['skuCode'],
        },
        'admin-settings.clipper.index': {
            uri: 'settings\/clipper',
            methods: ['GET', 'HEAD'],
        },
        'admin-settings.clipper.update': {
            uri: 'settings\/clipper',
            methods: ['PUT'],
        },
        'careers.show': {
            uri: 'careers\/{slug}',
            methods: ['GET', 'HEAD'],
            parameters: ['slug'],
        },
        'affiliate.landing': { uri: 'affiliate', methods: ['GET', 'HEAD'] },
        'affiliate.register': {
            uri: 'affiliate\/daftar',
            methods: ['GET', 'HEAD'],
        },
        'affiliate.register.store': {
            uri: 'affiliate\/daftar',
            methods: ['POST'],
        },
        'affiliate-dashboard.index': {
            uri: 'affiliate-dashboard',
            methods: ['GET', 'HEAD'],
        },
        'affiliate-dashboard.commissions': {
            uri: 'affiliate-dashboard\/commissions',
            methods: ['GET', 'HEAD'],
        },
        'affiliate-dashboard.withdrawals': {
            uri: 'affiliate-dashboard\/withdrawals',
            methods: ['GET', 'HEAD'],
        },
        'affiliate-dashboard.withdrawals.store': {
            uri: 'affiliate-dashboard\/withdrawals',
            methods: ['POST'],
        },
        'affiliate-dashboard.profile.update': {
            uri: 'affiliate-dashboard\/profile',
            methods: ['PUT'],
        },
        'affiliate-dashboard.bank-accounts.index': {
            uri: 'affiliate-dashboard\/bank-accounts',
            methods: ['GET', 'HEAD'],
        },
        'affiliate-dashboard.bank-accounts.store': {
            uri: 'affiliate-dashboard\/bank-accounts',
            methods: ['POST'],
        },
        'affiliate-dashboard.bank-accounts.update': {
            uri: 'affiliate-dashboard\/bank-accounts\/{id}',
            methods: ['PUT'],
            parameters: ['id'],
        },
        'affiliate-dashboard.bank-accounts.destroy': {
            uri: 'affiliate-dashboard\/bank-accounts\/{id}',
            methods: ['DELETE'],
            parameters: ['id'],
        },
        'affiliate-dashboard.bank-accounts.set-default': {
            uri: 'affiliate-dashboard\/bank-accounts\/{id}\/default',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'affiliate-dashboard.clipper.index': {
            uri: 'affiliate-dashboard\/clipper',
            methods: ['GET', 'HEAD'],
        },
        'affiliate-dashboard.clipper.store': {
            uri: 'affiliate-dashboard\/clipper',
            methods: ['POST'],
        },
        'sales-dashboard.index': {
            uri: 'sales-dashboard',
            methods: ['GET', 'HEAD'],
        },
        'sales-dashboard.orders.index': {
            uri: 'sales-dashboard\/orders',
            methods: ['GET', 'HEAD'],
        },
        'sales-dashboard.orders.show': {
            uri: 'sales-dashboard\/orders\/{id}',
            methods: ['GET', 'HEAD'],
            parameters: ['id'],
        },
        'sales-dashboard.orders.update-status': {
            uri: 'sales-dashboard\/orders\/{id}\/status',
            methods: ['PATCH'],
            parameters: ['id'],
        },
        'sales-dashboard.orders.bulk-status': {
            uri: 'sales-dashboard\/orders\/bulk-status',
            methods: ['POST'],
        },
        'profile.edit': {
            uri: 'profile-user\/details',
            methods: ['GET', 'HEAD'],
        },
        'profile.update': { uri: 'profile-user\/details', methods: ['PATCH'] },
        'profile.destroy': {
            uri: 'profile-user\/details',
            methods: ['DELETE'],
        },
        'user-password.edit': {
            uri: 'profile-user\/password',
            methods: ['GET', 'HEAD'],
        },
        'user-password.update': {
            uri: 'profile-user\/password',
            methods: ['PUT'],
        },
        'two-factor.show': {
            uri: 'profile-user\/two-factor',
            methods: ['GET', 'HEAD'],
        },
        'storage.local': {
            uri: 'storage\/{path}',
            methods: ['GET', 'HEAD'],
            wheres: { path: '.*' },
            parameters: ['path'],
        },
        'storage.local.upload': {
            uri: 'storage\/{path}',
            methods: ['PUT'],
            wheres: { path: '.*' },
            parameters: ['path'],
        },
    },
};
if (typeof window !== 'undefined' && typeof window.Ziggy !== 'undefined') {
    Object.assign(Ziggy.routes, window.Ziggy.routes);
}
export { Ziggy };
