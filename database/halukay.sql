-- ============================================================
-- Halukay database schema (XAMPP MySQL/MariaDB, utf8mb4)
-- Import: phpMyAdmin > Import > choose this file > Go.
-- To re-import from scratch: drop database halukay; first.
--
-- Changes from the submitted data dictionary:
--   product.condition  -> item_condition  (condition is a reserved word)
--   product/offer/orders/order_item/payment/counter_offer money columns
--                       -> decimal(10,2) instead of double
--   product.size        -> varchar(20)    (was char(3))
--   product.department  -> new (Women, Men, Kids, Unisex)
--   product.color       -> new
--   product.auto_markdown -> new (seller opts in to automatic markdown)
--   orders.seller_id    -> new (one order per seller at checkout)
--   unique(order_item.product_id) -> a one-of-a-kind item is sold once
--   unique(cart_item.user_id, product_id) -> an item sits in a cart once
--   v_product_pricing   -> view that computes the sale price
--
-- Markdown rule (view v_product_pricing), only when auto_markdown = 1:
--   listed 30+ days -> 10% off, listed 60+ days -> 20% off
--
-- Seed accounts (change before any real use):
--   admin@halukay.test   Admin123!
--   seller@halukay.test  Seller123!   (Sample Shop A)
--   shopb@halukay.test   Seller123!   (Sample Shop B)
--   buyer@halukay.test   Buyer123!
-- ============================================================

create database if not exists halukay
  character set utf8mb4 collate utf8mb4_general_ci;
use halukay;

-- 1. user
create table user (
  user_id       int auto_increment primary key,
  full_name     varchar(100) not null,
  email         varchar(100) not null unique,
  password_hash varchar(255) not null,
  contact       varchar(15) null,
  role          varchar(10) not null,
  created_at    date not null default (curdate()),
  constraint chk_user_role check (role in ('Buyer', 'Seller', 'Admin'))
) engine = InnoDB;

-- 2. address
create table address (
  address_id  int auto_increment primary key,
  user_id     int not null,
  street      varchar(150) not null,
  city        varchar(50) not null,
  province    varchar(50) not null,
  postal_code char(4) null,
  constraint fk_address_user foreign key (user_id)
    references user (user_id) on delete cascade
) engine = InnoDB;

-- 3. category
create table category (
  category_id   int auto_increment primary key,
  category_name varchar(50) not null unique
) engine = InnoDB;

-- 4. product
create table product (
  product_id      int auto_increment primary key,
  seller_id       int not null,
  category_id     int not null,
  product_name    varchar(150) not null,
  description     varchar(500) null,
  department      varchar(10) not null,
  size            varchar(20) not null,
  color           varchar(30) not null,
  item_condition  varchar(20) not null,
  price           decimal(10,2) not null,
  min_offer_price decimal(10,2) null,
  status          varchar(15) not null default 'Available',
  allow_bargain   boolean not null default false,
  auto_markdown   boolean not null default false,
  arrival_date    date not null default (curdate()),
  constraint fk_product_seller foreign key (seller_id)
    references user (user_id) on delete restrict,
  constraint fk_product_category foreign key (category_id)
    references category (category_id) on delete restrict,
  constraint chk_product_department check (department in ('Women', 'Men', 'Kids', 'Unisex')),
  constraint chk_product_status check (status in ('Available', 'Sold')),
  constraint chk_product_price check (price > 0),
  constraint chk_product_min_offer check (min_offer_price is null or (min_offer_price > 0 and min_offer_price <= price)),
  index idx_product_browse (status, department, arrival_date)
) engine = InnoDB;

-- 5. product_image
create table product_image (
  image_id   int auto_increment primary key,
  product_id int not null,
  img_url    varchar(255) not null,
  constraint fk_image_product foreign key (product_id)
    references product (product_id) on delete cascade
) engine = InnoDB;

-- 6. cart_item
create table cart_item (
  cart_item_id int auto_increment primary key,
  user_id      int not null,
  product_id   int not null,
  date_added   date not null default (curdate()),
  constraint fk_cart_user foreign key (user_id)
    references user (user_id) on delete cascade,
  constraint fk_cart_product foreign key (product_id)
    references product (product_id) on delete cascade,
  constraint uq_cart_item unique (user_id, product_id)
) engine = InnoDB;

-- 7. wishlist
create table wishlist (
  wishlist_id int auto_increment primary key,
  user_id     int not null,
  product_id  int not null,
  constraint fk_wishlist_user foreign key (user_id)
    references user (user_id) on delete cascade,
  constraint fk_wishlist_product foreign key (product_id)
    references product (product_id) on delete cascade,
  constraint uq_wishlist unique (user_id, product_id)
) engine = InnoDB;

-- 8. offer
create table offer (
  offer_id      int auto_increment primary key,
  product_id    int not null,
  buyer_id      int not null,
  offered_price decimal(10,2) not null,
  message       varchar(255) null,
  status        varchar(15) not null default 'Pending',
  date_expiry   date null,
  date_offered  date not null default (curdate()),
  constraint fk_offer_product foreign key (product_id)
    references product (product_id) on delete cascade,
  constraint fk_offer_buyer foreign key (buyer_id)
    references user (user_id) on delete cascade,
  constraint chk_offer_price check (offered_price > 0),
  constraint chk_offer_status check (status in ('Pending', 'Accepted', 'Rejected', 'Countered', 'Expired'))
) engine = InnoDB;

-- 9. counter_offer
create table counter_offer (
  counter_id    int auto_increment primary key,
  offer_id      int not null,
  counter_price decimal(10,2) not null,
  message       varchar(255) null,
  status        varchar(15) not null default 'Pending',
  constraint fk_counter_offer foreign key (offer_id)
    references offer (offer_id) on delete cascade,
  constraint chk_counter_price check (counter_price > 0),
  constraint chk_counter_status check (status in ('Pending', 'Accepted', 'Rejected'))
) engine = InnoDB;

-- 10. orders (one order per seller)
create table orders (
  order_id     int auto_increment primary key,
  buyer_id     int not null,
  seller_id    int not null,
  address_id   int not null,
  total_amount decimal(10,2) not null,
  order_status varchar(15) not null default 'Pending',
  date_ordered date not null default (curdate()),
  constraint fk_orders_buyer foreign key (buyer_id)
    references user (user_id) on delete restrict,
  constraint fk_orders_seller foreign key (seller_id)
    references user (user_id) on delete restrict,
  constraint fk_orders_address foreign key (address_id)
    references address (address_id) on delete restrict,
  constraint chk_orders_total check (total_amount >= 0),
  constraint chk_orders_status check (order_status in ('Pending', 'Packed', 'Shipped', 'Delivered')),
  constraint chk_orders_parties check (buyer_id <> seller_id)
) engine = InnoDB;

-- 11. order_item
create table order_item (
  order_item_id int auto_increment primary key,
  order_id      int not null,
  product_id    int not null,
  offer_id      int null,
  final_price   decimal(10,2) not null,
  constraint fk_item_order foreign key (order_id)
    references orders (order_id) on delete cascade,
  constraint fk_item_product foreign key (product_id)
    references product (product_id) on delete restrict,
  constraint fk_item_offer foreign key (offer_id)
    references offer (offer_id) on delete set null,
  constraint uq_item_product unique (product_id),
  constraint uq_item_offer unique (offer_id),
  constraint chk_item_price check (final_price > 0)
) engine = InnoDB;

-- 12. payment
create table payment (
  payment_id     int auto_increment primary key,
  order_id       int not null unique,
  method         varchar(20) not null,
  amount         decimal(10,2) not null,
  payment_status varchar(15) not null default 'Pending',
  date_paid      date null,
  constraint fk_payment_order foreign key (order_id)
    references orders (order_id) on delete cascade,
  constraint chk_payment_method check (method in ('COD', 'Manual')),
  constraint chk_payment_amount check (amount >= 0),
  constraint chk_payment_status check (payment_status in ('Pending', 'Paid'))
) engine = InnoDB;

-- 13. review
create table review (
  review_id int auto_increment primary key,
  order_id  int not null unique,
  user_id   int not null,
  rating    int not null,
  comment   varchar(500) null,
  constraint fk_review_order foreign key (order_id)
    references orders (order_id) on delete cascade,
  constraint fk_review_user foreign key (user_id)
    references user (user_id) on delete restrict,
  constraint chk_review_rating check (rating between 1 and 5)
) engine = InnoDB;

-- ------------------------------------------------------------
-- View: product price with the automatic markdown applied
-- ------------------------------------------------------------
create or replace view v_product_pricing as
select pro.product_id,
       pro.price,
       datediff(curdate(), pro.arrival_date) days_listed,
       case
         when pro.auto_markdown = 1 and datediff(curdate(), pro.arrival_date) >= 60 then round(pro.price * 0.80, 2)
         when pro.auto_markdown = 1 and datediff(curdate(), pro.arrival_date) >= 30 then round(pro.price * 0.90, 2)
         else pro.price
       end sale_price
from product pro;

-- ------------------------------------------------------------
-- Seed data
-- ------------------------------------------------------------
insert into category (category_name) values
  ('Tops'), ('Jackets'), ('Bottoms'), ('Dresses'), ('Shoes'), ('Bags'), ('Accessories');

insert into user (user_id, full_name, email, password_hash, contact, role) values
  (1, 'Halukay Admin', 'admin@halukay.test',  '$2y$10$EqZhxE3.E7Ou1jETtmvItesy/cOK.BrQQI/mq3eglptxb28A6qVJm', null, 'Admin'),
  (2, 'Sample Shop A', 'seller@halukay.test', '$2y$10$xroVb2G8WmVpyvsYuarFWeAcgbbQwTuoRVYGJpWQ2uYiXZ6GcdMym', null, 'Seller'),
  (3, 'Sample Buyer',  'buyer@halukay.test',  '$2y$10$TD7PbQKHSt5d88q8pBqmI.Dn86XTSHLgb6XropCXyJ.1/8VHPSg4y', null, 'Buyer'),
  (4, 'Sample Shop B', 'shopb@halukay.test',  '$2y$10$xroVb2G8WmVpyvsYuarFWeAcgbbQwTuoRVYGJpWQ2uYiXZ6GcdMym', null, 'Seller');

insert into address (user_id, street, city, province, postal_code) values
  (3, '123 Sample St., Brgy. Sample', 'Quezon City', 'Metro Manila', '1100');

insert into product
  (seller_id, category_id, product_name, department, size, color, item_condition, price, min_offer_price, allow_bargain, auto_markdown, arrival_date)
values
  (2, 2, 'Denim trucker jacket',    'Unisex', 'M',         'Blue',  'Good',     450.00, null,   false, false, date_sub(curdate(), interval 3 day)),
  (4, 3, 'Corduroy straight pants', 'Men',    'L',         'Brown', 'Like new', 380.00, 320.00, true,  false, date_sub(curdate(), interval 5 day)),
  (2, 4, 'Floral midi dress',       'Women',  'S',         'Green', 'Good',     520.00, null,   false, false, date_sub(curdate(), interval 2 day)),
  (4, 1, 'Knit cardigan',           'Women',  'Free size', 'Cream', 'Fair',     300.00, 250.00, true,  false, date_sub(curdate(), interval 8 day)),
  (4, 1, 'Oversized flannel shirt', 'Unisex', 'XL',        'Red',   'Good',     300.00, null,   false, true,  date_sub(curdate(), interval 45 day)),
  (4, 3, 'Kids denim overalls',     'Kids',   '4-5Y',      'Blue',  'Good',     225.00, null,   false, true,  date_sub(curdate(), interval 70 day)),
  (2, 6, 'Leather shoulder bag',    'Women',  'One size',  'Black', 'Good',     700.00, null,   false, true,  date_sub(curdate(), interval 70 day)),
  (2, 3, 'Pleated mini skirt',      'Women',  'M',         'Gray',  'Like new', 300.00, null,   false, true,  date_sub(curdate(), interval 65 day));
