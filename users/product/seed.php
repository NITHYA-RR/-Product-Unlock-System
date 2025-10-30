<?php
include 'db.php';

$categories = ["Electronics", "Books", "Fashion"];
foreach ($categories as $cat) {
    $conn->query("INSERT INTO categories(category_name) VALUES ('$cat')");
}

$products = [
    ['Product A', 1, 'Desc A', 10.99, 10],
    ['Product B', 2, 'Desc B', 15.00, 10],
    ['Product C', 3, 'Desc C', 25.00, 10],
    ['Product D', 1, 'Desc D', 50.00, 10],
    ['Product E', 2, 'Desc E', 100.00, 10],
];
foreach ($products as $p) {
    $conn->query("INSERT INTO products (name, category_id, description, amount, validity_days) VALUES ('$p[0]',$p[1],'$p[2]',$p[3],$p[4])");
}
echo "Seeded!";
?>
