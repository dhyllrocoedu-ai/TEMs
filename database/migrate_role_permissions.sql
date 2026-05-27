-- Update role permissions to match TEMS workflow (run once in phpMyAdmin)
USE tems_db;

UPDATE roles SET
    description = 'System admin — monitor activity, manage users/roles, handle appeals',
    permissions = '["dashboard","reports","audit","users","roles","backup","notifications","appeals","appeals_fine","drivers_view","vehicles_view","violations_view","citations_view","payments_view","evidence_view","map_view"]'
WHERE name = 'administrator';

UPDATE roles SET
    description = 'Enforcement + GPS + appeals with fine adjustment',
    permissions = '["dashboard","reports","drivers","vehicles","violations","citations","evidence","map","gps","appeals","appeals_fine"]'
WHERE name = 'supervisor';

UPDATE roles SET
    description = 'Record violations, citations, and evidence',
    permissions = '["dashboard","drivers","vehicles","violations","citations","evidence","map","gps"]'
WHERE name = 'traffic_enforcer';

UPDATE roles SET
    description = 'Process payments and view records',
    permissions = '["dashboard","payments","payment_records","violations_view","citations_view","drivers_view","vehicles_view"]'
WHERE name = 'cashier';

UPDATE roles SET
    description = 'Office search and follow-up for walk-in visitors',
    permissions = '["dashboard","front_desk"]'
WHERE name = 'front_desk';

UPDATE roles SET
    permissions = '["portal","appeals"]'
WHERE name = 'citizen';
