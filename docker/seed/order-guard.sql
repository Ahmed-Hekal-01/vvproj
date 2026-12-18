-- Registers the order guard (extension/ejust) with OpenCart.
DELETE FROM oc_extension WHERE extension = 'ejust';
DELETE FROM oc_event WHERE code LIKE 'ejust_order_guard%';

INSERT INTO oc_extension (extension, type, code) VALUES ('ejust', 'other', 'order_guard');

INSERT INTO oc_event (code, description, `trigger`, `action`, status, sort_order) VALUES
  ('ejust_order_guard_model', 'Refuses order status changes that BR-03 does not permit.',
   'catalog/model/checkout/order.addHistory/before', 'extension/ejust/event/order_guard.model', 1, -1),
  ('ejust_order_guard_api', 'Shows the manager why a change was refused.',
   'catalog/controller/api/order/before', 'extension/ejust/event/order_guard.api', 1, -1);
