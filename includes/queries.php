<?php
// Product listing query, reused by the home page and (later) the catalog.
//
// $where and $order are SQL fragments written by the developer, never from user input.
// Values that come from a visitor go in $params and are bound as ? placeholders.
// Only available items are returned. The price shown is the sale price from v_product_pricing,
// and old_price is filled only when an automatic markdown is active.
function fetch_product_cards($where = '', array $params = [], $order = 'pro.arrival_date desc, pro.product_id desc', $limit = 24, $offset = 0)
{
    $viewer = current_user();
    $viewerId = $viewer && $viewer['role'] === 'Buyer' ? (int) $viewer['user_id'] : 0;
    $sql = "select pro.product_id, pro.product_name name, pro.size, pro.item_condition condition_name, pro.color,
                   pro.allow_bargain offers,
                   exists(select 1 from wishlist w where w.product_id=pro.product_id and w.user_id=$viewerId) saved,
                   vpp.sale_price price,
                   if(vpp.sale_price < vpp.price, vpp.price, null) old_price,
                   usr.full_name shop,
                   (select pim.img_url
                    from product_image pim
                    where pim.product_id = pro.product_id
                    order by pim.image_id
                    limit 1
                   ) img_url
            from product pro
            join v_product_pricing vpp on vpp.product_id = pro.product_id
            join user usr on usr.user_id = pro.seller_id
            where pro.status = 'Available'";

    if ($where !== '') {
        $sql .= " and ($where)";
    }
    $sql .= " order by $order limit " . max(1, (int) $limit) . ' offset ' . max(0, (int) $offset);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
