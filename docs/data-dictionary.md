# قاموس البيانات

مولّد من قاعدة بُنيت بنفس الـ migrations. الأعمدة `created_at` و`updated_at` محذوفة من العرض عندما تكون عادية.

## `cities`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `name_ar` | varchar(80) | لا | UNIQUE |
| `name_en` | varchar(80) | لا | UNIQUE |
| `latitude` | decimal(10,7) | لا |  |
| `longitude` | decimal(10,7) | لا |  |
| `is_active` | boolean | لا |  |

## `roles`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `name` | varchar(40) | لا | UNIQUE |
| `label_ar` | varchar(80) | لا |  |
| `label_en` | varchar(80) | لا |  |

## `permissions`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `name` | varchar(80) | لا | UNIQUE |
| `label_ar` | varchar(120) | لا |  |

## `permission_role`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `role_id` | bigint | لا | PK، FK ← `roles`، ‏CASCADE |
| `permission_id` | bigint | لا | PK، FK ← `permissions`، ‏CASCADE |

## `users`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `name` | varchar(255) | لا |  |
| `email` | varchar(255) | لا | UNIQUE |
| `email_verified_at` | datetime | نعم |  |
| `password` | varchar(255) | لا |  |
| `remember_token` | varchar(100) | نعم |  |
| `role_id` | bigint | لا | FK ← `roles`، ‏RESTRICT |
| `city_id` | bigint | نعم | FK ← `cities`، ‏SET NULL |
| `phone` | varchar(20) | نعم | UNIQUE |
| `status` | enum | لا | `active`، `suspended` |
| `locale` | varchar(5) | لا |  |

## `pharmacies`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `owner_id` | bigint | لا | FK ← `users`، ‏RESTRICT |
| `city_id` | bigint | لا | FK ← `cities`، ‏RESTRICT |
| `name_ar` | varchar(150) | لا |  |
| `name_en` | varchar(150) | نعم |  |
| `license_number` | varchar(60) | لا | UNIQUE |
| `phone` | varchar(20) | لا |  |
| `whatsapp` | varchar(20) | نعم |  |
| `address_ar` | varchar(255) | لا |  |
| `latitude` | decimal(10,7) | لا |  |
| `longitude` | decimal(10,7) | لا |  |
| `review_status` | enum | لا | `pending`، `approved`، `rejected`، `suspended` |
| `operational_status` | enum | لا | `operating`، `temporarily_closed` |
| `is_24h` | boolean | لا |  |
| `stock_updated_at` | datetime | نعم |  |

## `pharmacy_reviews`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `pharmacy_id` | bigint | لا | FK ← `pharmacies`، ‏RESTRICT |
| `admin_id` | bigint | لا | FK ← `users`، ‏RESTRICT |
| `from_status` | enum | لا | `pending`، `approved`، `rejected`، `suspended` |
| `to_status` | enum | لا | `pending`، `approved`، `rejected`، `suspended` |
| `reason` | varchar(500) | نعم |  |
| `created_at` | datetime | لا |  |

## `pharmacy_hours`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `pharmacy_id` | bigint | لا | FK ← `pharmacies`، ‏CASCADE |
| `day_of_week` | tinyint unsigned | لا |  |
| `opens_at` | time | لا |  |
| `closes_at` | time | لا |  |

فريد معاً: `(pharmacy_id, day_of_week, opens_at)`

## `active_ingredients`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `name_ar` | varchar(150) | لا |  |
| `name_en` | varchar(150) | لا | UNIQUE |

## `medicine_ingredient`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `medicine_id` | bigint | لا | PK، FK ← `medicines`، ‏CASCADE |
| `active_ingredient_id` | bigint | لا | PK، FK ← `active_ingredients`، ‏RESTRICT |
| `strength_value` | decimal(10,3) | لا |  |
| `strength_unit` | enum | لا | `mg`، `mcg`، `g`، `iu`، `percent` |
| `per_volume_ml` | decimal(8,2) | نعم |  |

## `medicines`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `name_ar` | varchar(150) | لا |  |
| `name_en` | varchar(150) | لا |  |
| `manufacturer` | varchar(150) | نعم |  |
| `dosage_form` | enum | لا | `tablet`، `capsule`، `syrup`، `suspension`، `injection`، `inhaler`، `cream`، `drops`، `suppository`، `powder` |
| `pack_size` | varchar(60) | نعم |  |
| `barcode` | varchar(20) | نعم | UNIQUE |
| `dispensing_type` | enum | لا | `otc`، `prescription`، `controlled` |
| `search_text` | varchar(600) | لا |  |
| `composition_key` | char(64) | لا |  |
| `is_active` | boolean | لا |  |
| `deactivation_reason` | varchar(255) | نعم |  |

فريد معاً: `(name_en, pack_size, composition_key)`

## `pharmacy_medicine`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `pharmacy_id` | bigint | لا | FK ← `pharmacies`، ‏RESTRICT |
| `medicine_id` | bigint | لا | FK ← `medicines`، ‏RESTRICT |
| `price` | decimal(12,2) | لا |  |
| `reorder_level` | int unsigned | لا |  |

فريد معاً: `(pharmacy_id, medicine_id)`

## `stock_batches`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `pharmacy_medicine_id` | bigint | لا | FK ← `pharmacy_medicine`، ‏RESTRICT |
| `supplier_id` | bigint | نعم | FK ← `suppliers`، ‏SET NULL |
| `batch_number` | varchar(50) | لا |  |
| `expiry_date` | date | لا |  |
| `quantity` | int unsigned | لا |  |

فريد معاً: `(pharmacy_medicine_id, batch_number)`

## `reservations`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `code` | char(8) | لا | UNIQUE |
| `customer_id` | bigint | لا | FK ← `users`، ‏RESTRICT |
| `pharmacy_medicine_id` | bigint | لا | FK ← `pharmacy_medicine`، ‏RESTRICT |
| `quantity` | int unsigned | لا |  |
| `unit_price` | decimal(12,2) | لا |  |
| `status` | enum | لا | `active`، `picked_up`، `cancelled`، `expired` |
| `expires_at` | datetime | لا |  |
| `closed_at` | datetime | نعم |  |
| `closed_by` | bigint | نعم | FK ← `users`، ‏SET NULL |
| `cancel_reason` | varchar(255) | نعم |  |

## `inventory_logs`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `pharmacy_medicine_id` | bigint | لا | FK ← `pharmacy_medicine`، ‏RESTRICT |
| `stock_batch_id` | bigint | نعم | FK ← `stock_batches`، ‏RESTRICT |
| `reservation_id` | bigint | نعم | FK ← `reservations`، ‏RESTRICT |
| `user_id` | bigint | نعم | FK ← `users`، ‏RESTRICT |
| `type` | enum | لا | `stock_in`، `dispense`، `adjustment`، `expired_disposal`، `hold`، `release` |
| `source` | enum | لا | `manual`، `csv`، `reservation`، `restock`، `system` |
| `quantity_change` | int | لا |  |
| `quantity_before` | int unsigned | نعم |  |
| `quantity_after` | int unsigned | نعم |  |
| `held_change` | int | لا |  |
| `reason` | varchar(255) | نعم |  |
| `created_at` | datetime | لا |  |

## `availability_requests`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `customer_id` | bigint | لا | FK ← `users`، ‏CASCADE |
| `medicine_id` | bigint | لا | FK ← `medicines`، ‏CASCADE |
| `city_id` | bigint | لا | FK ← `cities`، ‏RESTRICT |
| `status` | enum | لا | `open`، `notified`، `cancelled` |
| `notified_at` | datetime | نعم |  |

فريد معاً: `(customer_id, medicine_id, city_id)`

## `customer_interactions`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `pharmacy_id` | bigint | لا | FK ← `pharmacies`، ‏RESTRICT |
| `customer_id` | bigint | لا | FK ← `users`، ‏RESTRICT |
| `handled_by` | bigint | نعم | FK ← `users`، ‏SET NULL |
| `type` | enum | لا | `inquiry`، `complaint`، `follow_up` |
| `channel` | enum | لا | `app`، `phone`، `whatsapp`، `in_person` |
| `subject` | varchar(150) | لا |  |
| `notes` | text | نعم |  |
| `status` | enum | لا | `open`، `closed` |
| `follow_up_at` | datetime | نعم |  |

## `search_logs`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `term` | varchar(150) | لا |  |
| `normalized_term` | varchar(150) | لا |  |
| `medicine_id` | bigint | نعم | FK ← `medicines`، ‏SET NULL |
| `city_id` | bigint | نعم | FK ← `cities`، ‏SET NULL |
| `results_count` | int unsigned | لا |  |
| `created_at` | datetime | لا |  |

## `notifications`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | uuid | لا | PK |
| `type` | varchar(255) | لا |  |
| `notifiable_type` | varchar(255) | لا |  |
| `notifiable_id` | bigint | لا |  |
| `data` | text | لا |  |
| `read_at` | datetime | نعم |  |

## `suppliers`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `name` | varchar(150) | لا | UNIQUE |
| `city_id` | bigint | نعم | FK ← `cities`، ‏SET NULL |
| `phone` | varchar(20) | لا |  |
| `email` | varchar(150) | نعم |  |
| `is_active` | boolean | لا |  |

## `supplier_prices`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `supplier_id` | bigint | لا | FK ← `suppliers`، ‏CASCADE |
| `medicine_id` | bigint | لا | FK ← `medicines`، ‏CASCADE |
| `price` | decimal(12,2) | لا |  |
| `min_quantity` | int unsigned | لا |  |
| `valid_until` | date | نعم |  |

فريد معاً: `(supplier_id, medicine_id)`

## `restock_orders`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `pharmacy_id` | bigint | لا | FK ← `pharmacies`، ‏RESTRICT |
| `supplier_id` | bigint | لا | FK ← `suppliers`، ‏RESTRICT |
| `created_by` | bigint | لا | FK ← `users`، ‏RESTRICT |
| `status` | enum | لا | `draft`، `sent`، `received`، `cancelled` |
| `sent_at` | datetime | نعم |  |
| `received_at` | datetime | نعم |  |
| `notes` | varchar(500) | نعم |  |

## `restock_order_items`

| العمود | النوع | فارغ؟ | ملاحظات |
|---|---|---|---|
| `id` | bigint | لا | PK |
| `restock_order_id` | bigint | لا | FK ← `restock_orders`، ‏CASCADE |
| `medicine_id` | bigint | لا | FK ← `medicines`، ‏RESTRICT |
| `quantity` | int unsigned | لا |  |
| `unit_price` | decimal(12,2) | لا |  |
| `received_quantity` | int unsigned | لا |  |

فريد معاً: `(restock_order_id, medicine_id)`
