<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/catalog.php';

// Admins only. AJAX calls get a JSON error, normal visits go to the login page.
require_admin(isset($_GET['ajax']));
$pdo = db();

// ================== HELPERS ==================
function cleanPath($p) {
    $p = trim((string)$p);
    $p = trim($p, "\"' ");
    $p = str_replace('\\', '/', $p);
    $p = preg_replace('#(?<!:)/{2,}#', '/', $p);
    return $p;
}

function formatStatus($status) {
    $statusMap = [
            'pending'    => ['class' => 'badge-warning', 'text' => 'Pending'],
            'processing' => ['class' => 'badge-warning', 'text' => 'Processing'],
            'shipped'    => ['class' => 'badge-info',    'text' => 'Shipped'],
            'completed'  => ['class' => 'badge-success', 'text' => 'Completed'],
            'cancelled'  => ['class' => 'badge-danger',  'text' => 'Cancelled']
    ];
    $status = strtolower((string)$status);
    $info = $statusMap[$status] ?? ['class' => 'badge-info', 'text' => ucfirst($status)];
    return "<span class='badge {$info['class']}'>{$info['text']}</span>";
}

function formatDate($date) {
    if (!$date) return '';
    return date('M d, Y', strtotime($date));
}

function formatPrice($price) {
    return '₪ ' . number_format((float)$price, 2);
}

function normalizeStatusFromStock($stock) {
    $stock = (int)$stock;
    if ($stock <= 0) return 'sold_out';
    if ($stock <= 5) return 'low_stock';
    return 'in_stock';
}


function adminAsset($path) {
    $path = cleanPath($path);
    $path = ltrim($path, '/');

    $placeholder = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="120" height="120"%3E%3Crect fill="%23ddd" width="120" height="120"/%3E%3Ctext x="50%25" y="50%25" text-anchor="middle" dy=".3em" fill="%23999" font-size="12"%3ENo Image%3C/text%3E%3C/svg%3E';
    if ($path === '') return $placeholder;

    if (preg_match('/^https?:\/\//i', $path)) return $path;

    // filename only => uploads/products/filename
    if (strpos($path, '/') === false) {
        $path = 'uploads/products/' . $path;
    }

    $allowed = [
            'uploads/products/',
            'pic/',
            'webprojectphotos/'
    ];

    $ok = false;
    foreach ($allowed as $pref) {
        if (stripos($path, $pref) === 0) { $ok = true; break; }
    }
    if (!$ok) return $placeholder;

    return $path;
}


function findMissingProductImage($product) {
    $dirs = [
            __DIR__ . '/uploads/products/',
            __DIR__ . '/pic/',
            __DIR__ . '/webprojectphotos/',
    ];

    $keys = [];

    if (!empty($product['id'])) $keys[] = (string)$product['id'];
    if (!empty($product['sku'])) $keys[] = (string)$product['sku'];

    if (!empty($product['name'])) {
        $name = trim((string)$product['name']);
        if ($name !== '') $keys[] = $name;

        // Unicode safe slug (Arabic + English + numbers)
        $slug = mb_strtolower($name, 'UTF-8');
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '_', $slug);
        $slug = trim($slug, '_');
        if ($slug !== '') $keys[] = $slug;
    }

    $exts = ['webp','jpg','jpeg','png','gif'];

    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;

        // exact key.ext
        foreach ($keys as $k) {
            foreach ($exts as $ex) {
                $candidate = $dir . $k . '.' . $ex;
                if (is_file($candidate)) {
                    $rel = str_replace(__DIR__ . '/', '', $candidate);
                    return cleanPath($rel);
                }
            }
        }

        // contains *key*.ext
        foreach ($keys as $k) {
            $k = trim($k);
            if ($k === '') continue;

            foreach ($exts as $ex) {
                $pattern = $dir . '*' . $k . '*.' . $ex;
                foreach (glob($pattern) as $hit) {
                    if (is_file($hit)) {
                        $rel = str_replace(__DIR__ . '/', '', $hit);
                        return cleanPath($rel);
                    }
                }
            }
        }
    }

    return '';
}

function pickMainImage($row) {
    if (!empty($row['images'])) {
        $arr = json_decode($row['images'], true);
        if (is_array($arr)) {
            $arr = array_values(array_filter(array_map('cleanPath', $arr)));
            if (!empty($arr[0])) return $arr[0];
        }
    }
    if (!empty($row['image'])) return cleanPath($row['image']);
    return '';
}

function pickSecondImage($row) {
    if (!empty($row['images'])) {
        $arr = json_decode($row['images'], true);
        if (is_array($arr)) {
            $arr = array_values(array_filter(array_map('cleanPath', $arr)));
            if (!empty($arr[1])) return $arr[1];
        }
    }
    return '';
}


function uploadImageToProducts($tmp, $name) {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','webp'];
    if (!in_array($ext, $allowed, true)) return '';
    if (@getimagesize($tmp) === false) return '';          // must really be an image
    if (filesize($tmp) > 5 * 1024 * 1024) return '';        // max 5 MB

    $relativeDir = 'uploads/products/';
    $dirFs = __DIR__ . '/' . $relativeDir;
    if (!is_dir($dirFs)) @mkdir($dirFs, 0755, true);

    $safe = uniqid('p_', true) . '.' . $ext;
    $dest = $dirFs . $safe;

    if (!move_uploaded_file($tmp, $dest)) return '';

    return $relativeDir . $safe;
}

function getProductColumns(PDO $pdo) {
    $cols = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_ASSOC);
    return array_map(fn($c) => $c['Field'], $cols);
}
function hasCol($col, $colNames) {
    return in_array($col, $colNames, true);
}


if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    $ajax = $_GET['ajax'];

    $writeActions = ['order_update_status', 'product_save', 'product_delete', 'product_stock', 'user_add', 'user_delete'];
    if (in_array($ajax, $writeActions, true)) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['success' => false, 'message' => 'POST required'], 405);
        require_admin_write();
    }


    // -------- ORDER DETAILS --------
    if ($ajax === 'order_details') {
        $orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $orderNumber = isset($_GET['order']) ? trim($_GET['order']) : '';

        try {
            if ($orderId > 0) {
                $stmt = $pdo->prepare("SELECT * FROM orders WHERE id=? LIMIT 1");
                $stmt->execute([$orderId]);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number=? LIMIT 1");
                $stmt->execute([$orderNumber]);
            }

            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                echo json_encode(['success' => false, 'message' => 'Order not found']);
                exit;
            }

            $stmt = $pdo->prepare("
                SELECT
                    oi.*,
                    p.image  AS p_image,
                    p.images AS p_images
                FROM order_items oi
                LEFT JOIN products p ON p.id = oi.product_id
                WHERE oi.order_id=?
                ORDER BY oi.id ASC
            ");
            $stmt->execute([(int)$order['id']]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as &$it) {
                $img = '';
                if (!empty($it['p_images'])) {
                    $arr = json_decode($it['p_images'], true);
                    if (is_array($arr) && !empty($arr[0])) $img = cleanPath($arr[0]);
                }
                if ($img === '' && !empty($it['p_image'])) $img = cleanPath($it['p_image']);
                if ($img === '' && !empty($it['image'])) $img = cleanPath($it['image']);
                $it['product_image'] = adminAsset($img);
            }
            unset($it);

            $orderOut = [
                    'id'            => (int)$order['id'],
                    'order_number'  => $order['order_number'] ?? '',
                    'customer_name' => trim(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')),
                    'email'         => $order['email'] ?? '',
                    'phone'         => $order['phone'] ?? '',
                    'payment_method'=> $order['payment_method'] ?? '',
                    'address'       => $order['address'] ?? '',
                    'city'          => $order['city'] ?? '',
                    'postal_code'   => $order['postal_code'] ?? '',
                    'country'       => $order['country'] ?? '',
                    'subtotal'      => (float)($order['subtotal'] ?? 0),
                    'shipping'      => (float)($order['shipping'] ?? 0),
                    'discount'      => (float)($order['discount'] ?? 0),
                    'promo_code'    => $order['promo_code'] ?? '',
                    'total'         => (float)($order['total'] ?? 0),
                    'items'         => $items
            ];

            echo json_encode(['success' => true, 'order' => $orderOut]);
            exit;

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Failed to load order details']);
            exit;
        }
    }

    // -------- UPDATE ORDER STATUS
    if ($ajax === 'order_update_status') {
        $data = json_decode(file_get_contents('php://input'), true);
        $orderId = (int)($data['orderId'] ?? 0);
        $status  = trim($data['status'] ?? '');

        $valid = ['pending','processing','shipped','completed','cancelled'];
        if ($orderId <= 0 || !in_array($status, $valid, true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("UPDATE orders SET status=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$status, $orderId]);
            echo json_encode(['success' => true]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Update failed']);
            exit;
        }
    }

    // -------- SAVE PRODUCT (add/edit) --------
    if ($ajax === 'product_save') {
        $colNames = getProductColumns($pdo);

        $id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name   = trim($_POST['name'] ?? '');
        $price  = (float)($_POST['price'] ?? 0);
        $stock  = (int)($_POST['stock'] ?? 0);
        $status = trim($_POST['status'] ?? '');

        $sku    = trim($_POST['sku'] ?? '');
        $desc   = trim($_POST['description'] ?? '');
        $sizesRaw = trim($_POST['sizes'] ?? '');

        if ($status === '') $status = normalizeStatusFromStock($stock);

        if ($name === '' || $price <= 0) {
            echo json_encode(['success' => false, 'message' => 'Name and price are required']);
            exit;
        }

        if (hasCol('sku', $colNames) && $sku === '') {
            $sku = 'P-' . ($id > 0 ? $id : time());
        }

        $sizesJson = '';
        if (hasCol('sizes', $colNames)) {
            if ($sizesRaw !== '') {
                $arr = array_values(array_filter(array_map('trim', explode(',', $sizesRaw))));
                if (empty($arr)) $arr = ["One Size"];
                $sizesJson = json_encode($arr, JSON_UNESCAPED_UNICODE);
            } else {
                $sizesJson = json_encode(["One Size"], JSON_UNESCAPED_UNICODE);
            }
        }

        // ========= Upload multiple images =========
        $uploaded = [];
        if (!empty($_FILES['image_files']) && is_array($_FILES['image_files']['name'])) {
            for ($i=0; $i<count($_FILES['image_files']['name']); $i++) {
                if ($_FILES['image_files']['error'][$i] === UPLOAD_ERR_OK) {
                    $tmp  = $_FILES['image_files']['tmp_name'][$i];
                    $orig = $_FILES['image_files']['name'][$i];
                    $path = uploadImageToProducts($tmp, $orig);
                    if ($path !== '') $uploaded[] = cleanPath($path);
                }
            }
        }

        $mainImage = '';
        $imagesJson = '';

        if (!empty($uploaded)) {
            $mainImage = $uploaded[0];
            $imagesJson = json_encode($uploaded, JSON_UNESCAPED_UNICODE);
        }

        try {
            $pdo->beginTransaction();

            if ($id > 0) {
                $old = $pdo->prepare("SELECT * FROM products WHERE id=? LIMIT 1");
                $old->execute([$id]);
                $oldRow = $old->fetch(PDO::FETCH_ASSOC);
                if (!$oldRow) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'message' => 'Product not found']);
                    exit;
                }

                if ($mainImage === '') $mainImage = cleanPath($oldRow['image'] ?? '');
                if ($imagesJson === '' && hasCol('images', $colNames)) {
                    $imagesJson = $oldRow['images'] ?? '';
                }

                $fields = [];
                $vals   = [];

                $fields[] = "name=?";   $vals[] = $name;
                $fields[] = "price=?";  $vals[] = $price;
                $fields[] = "stock=?";  $vals[] = $stock;
                $fields[] = "status=?"; $vals[] = $status;

                if (hasCol('sku', $colNames)) { $fields[] = "sku=?"; $vals[] = $sku; }
                if (hasCol('description', $colNames)) { $fields[] = "description=?"; $vals[] = $desc; }
                if (hasCol('sizes', $colNames)) { $fields[] = "sizes=?"; $vals[] = $sizesJson; }

                if (hasCol('image', $colNames)) { $fields[] = "image=?"; $vals[] = $mainImage; }
                if (hasCol('images', $colNames)) { $fields[] = "images=?"; $vals[] = $imagesJson; }

                if (hasCol('updated_at', $colNames)) $fields[] = "updated_at=NOW()";

                $vals[] = $id;

                $sql = "UPDATE products SET " . implode(',', $fields) . " WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($vals);

                $pdo->commit();
                echo json_encode(['success' => true]);
                exit;
            }

            // INSERT new
            $columns = [];
            $place   = [];
            $vals    = [];

            $columns[] = "name";  $place[] = "?"; $vals[] = $name;
            $columns[] = "price"; $place[] = "?"; $vals[] = $price;
            $columns[] = "stock"; $place[] = "?"; $vals[] = $stock;
            $columns[] = "status";$place[] = "?"; $vals[] = $status;

            if (hasCol('sku', $colNames)) { $columns[]="sku"; $place[]="?"; $vals[]=$sku; }
            if (hasCol('description', $colNames)) { $columns[]="description"; $place[]="?"; $vals[]=$desc; }
            if (hasCol('sizes', $colNames)) { $columns[]="sizes"; $place[]="?"; $vals[]=$sizesJson; }

            if (hasCol('image', $colNames)) { $columns[]="image"; $place[]="?"; $vals[]=$mainImage; }
            if (hasCol('images', $colNames)) { $columns[]="images"; $place[]="?"; $vals[]=$imagesJson; }

            if (hasCol('created_at', $colNames)) { $columns[]="created_at"; $place[]="NOW()"; }
            if (hasCol('updated_at', $colNames)) { $columns[]="updated_at"; $place[]="NOW()"; }

            $sql = "INSERT INTO products (" . implode(',', $columns) . ") VALUES (" . implode(',', $place) . ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($vals);

            $newId = (int)$pdo->lastInsertId();
            $pdo->commit();

            echo json_encode(['success' => true, 'id' => $newId]);
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Save failed: ' . $e->getMessage()]);
            exit;
        }
    }

    // -------- DELETE PRODUCT --------
    if ($ajax === 'product_delete') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int)($data['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit;
        }

        try {
            $checkOrders = $pdo->prepare("SELECT COUNT(*) as order_count FROM order_items WHERE product_id = ?");
            $checkOrders->execute([$id]);
            $orderCount = (int)($checkOrders->fetch(PDO::FETCH_ASSOC)['order_count'] ?? 0);

            if ($orderCount > 0) {
                $stmt = $pdo->prepare("UPDATE products SET stock = 0, status = 'sold_out' WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true, 'message' => 'Product marked as sold out (has order history)']);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);

            echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                echo json_encode(['success' => false, 'message' => 'Cannot delete product - it has associated orders']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Delete failed: ' . $e->getMessage()]);
            }
            exit;
        }
    }

    // -------- QUICK STOCK UPDATE --------
    if ($ajax === 'product_stock') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int)($data['id'] ?? 0);
        $stock = (int)($data['stock'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit;
        }
        $status = normalizeStatusFromStock($stock);

        try {
            $stmt = $pdo->prepare("UPDATE products SET stock=?, status=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$stock, $status, $id]);
            echo json_encode(['success' => true]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Stock update failed']);
            exit;
        }
    }



    // -------- LIST USERS --------
    if ($ajax === 'users_list') {
        try {
            $users = $pdo->query("SELECT id, email, role, is_verified FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'users' => $users]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Failed to load users']);
            exit;
        }
    }

    // -------- ADD USER --------
    if ($ajax === 'user_add') {
        $data = json_decode(file_get_contents('php://input'), true);
        $email = trim($data['email'] ?? '');
        $passwordPlain = trim($data['password'] ?? '');
        $role = trim($data['role'] ?? 'customer');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email']);
            exit;
        }
        if (strlen($passwordPlain) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
            exit;
        }
        if (!in_array($role, ['admin','customer'], true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid role']);
            exit;
        }

        try {
            // prevent duplicates
            $chk = $pdo->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
            $chk->execute([$email]);
            if ($chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Email already exists']);
                exit;
            }

            $hash = password_hash($passwordPlain, PASSWORD_DEFAULT);

            // make verified by default in admin panel
            $stmt = $pdo->prepare("INSERT INTO users (email, password, role, is_verified) VALUES (?, ?, ?, 1)");
            $stmt->execute([$email, $hash, $role]);

            echo json_encode(['success' => true]);
            exit;

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Failed to add user']);
            exit;
        }
    }

    // -------- DELETE USER --------
    if ($ajax === 'user_delete') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int)($data['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
            exit;
        }

        try {
            // optional safety: do not delete last admin
            $stmt = $pdo->prepare("SELECT role FROM users WHERE id=? LIMIT 1");
            $stmt->execute([$id]);
            $u = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$u) {
                echo json_encode(['success' => false, 'message' => 'User not found']);
                exit;
            }

            if ($id === current_user()['id']) {
                echo json_encode(['success' => false, 'message' => 'You cannot delete your own account while logged in']);
                exit;
            }

            if ($u['role'] === 'admin') {
                $countAdmins = $pdo->query("SELECT COUNT(*) AS c FROM users WHERE role='admin'")->fetch(PDO::FETCH_ASSOC);
                $c = (int)($countAdmins['c'] ?? 0);
                if ($c <= 1) {
                    echo json_encode(['success' => false, 'message' => 'Cannot delete the last admin']);
                    exit;
                }
            }

            $del = $pdo->prepare("DELETE FROM users WHERE id=?");
            $del->execute([$id]);

            echo json_encode(['success' => true]);
            exit;

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
            exit;
        }
    }

    echo json_encode(['success' => false, 'message' => 'Unknown ajax action']);
    exit;
}


$stats = ['revenue'=>0,'orders'=>0,'products'=>0,'customers'=>0];

$stmt = $pdo->query("SELECT COUNT(*) as total_orders, COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total ELSE 0 END), 0) as total_revenue FROM orders");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['orders']  = $result['total_orders'] ?? 0;
$stats['revenue'] = $result['total_revenue'] ?? 0;

try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_products FROM products");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['products'] = $result['total_products'] ?? 0;
} catch(PDOException $e) { $stats['products'] = 0; }

try {
    $stmt = $pdo->query("SELECT COUNT(DISTINCT email) as total_customers FROM customers");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['customers'] = $result['total_customers'] ?? 0;
} catch(PDOException $e) { $stats['customers'] = 0; }

$recentOrders = $pdo->query("
    SELECT
        o.id,
        o.order_number,
        CONCAT(o.first_name, ' ', o.last_name) as customer_name,
        o.created_at,
        o.total,
        o.status
    FROM orders o
    ORDER BY o.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$allOrders = $pdo->query("
    SELECT
        o.id,
        o.order_number,
        CONCAT(o.first_name, ' ', o.last_name) as customer_name,
        o.created_at,
        o.total,
        o.status,
        GROUP_CONCAT(oi.product_name SEPARATOR ', ') as products,
        COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$customers = [];
try {
    $customers = $pdo->query("
        SELECT
            c.email,
            c.first_name,
            c.last_name,
            c.total_orders,
            c.total_spent,
            c.created_at
        FROM customers c
        ORDER BY c.total_spent DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) { $customers = []; }

// products + detect columns
$products = [];
$colNames = [];
$hasImagesJson = false;
$hasSku = false;
$hasDesc = false;
$hasSizes = false;

try {
    $colNames = getProductColumns($pdo);
    $hasImagesJson = hasCol('images', $colNames);
    $hasSku  = hasCol('sku', $colNames);
    $hasDesc = hasCol('description', $colNames);
    $hasSizes= hasCol('sizes', $colNames);

    $select = "id, name, price, stock, status";
    if (hasCol('image', $colNames)) $select .= ", image";
    if ($hasImagesJson) $select .= ", images";
    if ($hasSku) $select .= ", sku";
    if ($hasDesc) $select .= ", description";
    if ($hasSizes) $select .= ", sizes";

    $products = $pdo->query("SELECT $select FROM products ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as &$p) {
        $main = pickMainImage($p);

        // ✅ If DB image missing, search folders
        if ($main === '' || $main === null) {
            $found = findMissingProductImage($p);
            if ($found !== '') {
                $main = $found;
            }
        }

        $second = pickSecondImage($p);
        $p['admin_image'] = adminAsset($main);

        if ($second) {
            $p['admin_image_2'] = adminAsset($second);
        } else {
            $p['admin_image_2'] = $p['admin_image'];
        }
    }
    unset($p); // IMPORTANT: without this the next foreach overwrote the last product
} catch(PDOException $e) { $products = []; }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PALIROOTS Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f5f5f5; color: #111; }

        .sidebar { position: fixed; left: 0; top: 0; width: 250px; height: 100vh; background: #111; color: #fff; padding: 30px 0; z-index: 1000; overflow-y: auto; }
        .sidebar-logo { padding: 0 30px 20px; border-bottom: 1px solid #333; margin-bottom: 20px; }
        .sidebar-logo h1 { font-size: 18px; letter-spacing: 0.2em; font-weight: 700; }
        .sidebar-logo .sub { font-size: 11px; color: #999; margin-top: 5px; display:flex; justify-content:space-between; gap:10px; align-items:center; }
        .sidebar-logo .logout-btn { background:#fff; color:#111; border:none; border-radius:8px; padding:6px 10px; font-size:11px; cursor:pointer; font-weight:700; }
        .sidebar-logo .logout-btn:hover { opacity:.9; }

        .sidebar-menu { list-style: none; }
        .sidebar-menu li { padding: 15px 30px; cursor: pointer; transition: background 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 0.05em; }
        .sidebar-menu li:hover { background: #222; }
        .sidebar-menu li.active { background: #333; border-left: 3px solid #fff; }

        .main-content { margin-left: 250px; padding: 40px; }
        .header { background: #fff; padding: 25px 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; gap:12px; flex-wrap:wrap; }
        .header h2 { font-size: 24px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; }

        .refresh-btn { padding: 10px 20px; background: #111; color: #fff; border: none; border-radius: 6px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; cursor: pointer; font-weight: 600; transition: all 0.2s ease; }
        .refresh-btn:hover { background: #333; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card h3 { font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; color: #666; margin-bottom: 10px; }
        .stat-card .value { font-size: 32px; font-weight: 700; color: #111; }

        .section { display: none; }
        .section.active { display: block; }

        .table-container { background: #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 30px; }
        .table-header { padding: 20px 25px; border-bottom: 1px solid #e5e5e5; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .table-header h3 { font-size: 16px; text-transform: uppercase; letter-spacing: 0.08em; }

        .btn { padding: 10px 20px; border: none; border-radius: 6px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; cursor: pointer; font-weight: 600; transition: all 0.2s ease; }
        .btn-primary { background: #111; color: #fff; }
        .btn-primary:hover { background: #333; }
        .btn-success { background: #28a745; color: #fff; }
        .btn-success:hover { background: #218838; }
        .btn-danger { background: #dc3545; color: #fff; }
        .btn-danger:hover { background: #c82333; }
        .btn-warning { background: #ffc107; color: #111; }
        .btn-warning:hover { background: #e0a800; }
        .btn-small { padding: 6px 12px; font-size: 11px; }

        table { width: 100%; border-collapse: collapse; }
        thead { background: #f9f9f9; }
        th { padding: 15px 25px; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; color: #666; font-weight: 600; }
        td { padding: 20px 25px; border-bottom: 1px solid #f0f0f0; font-size: 13px; vertical-align:middle; }
        tr:hover { background: #fafafa; }

        .badge { display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }

        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .search-bar { padding: 12px 20px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; width: 300px; }

        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: #fff; border-radius: 10px; width: 90%; max-width: 900px; max-height: 90vh; overflow-y: auto; }
        .modal-header { padding: 25px; border-bottom: 1px solid #e5e5e5; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { font-size: 18px; text-transform: uppercase; letter-spacing: 0.08em; }
        .modal-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #666; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; }
        .modal-close:hover { color: #111; }
        .modal-body { padding: 25px; }
        .modal-footer { padding: 25px; border-top: 1px solid #e5e5e5; display: flex; gap: 10px; justify-content: flex-end; }

        .order-detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .order-detail-item { padding: 15px; background: #f9f9f9; border-radius: 8px; }
        .order-detail-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; color: #666; margin-bottom: 5px; }
        .order-detail-value { font-size: 14px; font-weight: 600; color: #111; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 8px; color: #666; font-weight: 600; }
        .form-group select, .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; font-family: inherit; }

        .hint { color:#666; font-size:12px; margin-top:6px; }

        /*  product image hover */
        .prod-img-wrap { width:44px; height:44px; border-radius:8px; overflow:hidden; position:relative; background:#f0f0f0; }
        .prod-img-wrap img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; transition: opacity .18s ease; }
        .prod-img-wrap img.img2 { opacity:0; }
        .prod-img-wrap:hover img.img1 { opacity:0; }
        .prod-img-wrap:hover img.img2 { opacity:1; }

        @media (max-width: 768px) {
            .sidebar { width: 200px; }
            .main-content { margin-left: 200px; padding: 20px; }
            .stats-grid { grid-template-columns: 1fr; }
            .search-bar { width: 100%; }
            td, th { padding: 12px; }
            .order-detail-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-logo">
        <h1>PALIROOTS</h1>
        <div class="sub">
            <span>ADMIN PANEL</span>
            <span style="display:flex;gap:6px">
                <a class="logout-btn" href="main.php" style="text-decoration:none">Store</a>
                <button class="logout-btn" type="button" onclick="doLogout()">Logout</button>
            </span>
        </div>
    </div>
    <ul class="sidebar-menu">
        <li class="active" data-section="dashboard">📊 Dashboard</li>
        <li data-section="orders">🛒 Orders</li>
        <li data-section="products">📦 Products</li>
        <li data-section="customers">👥 Customers</li>
        <li data-section="users">👤 Users</li>
        <li data-section="settings">⚙️ Settings</li>
    </ul>
</div>

<div class="main-content">

    <!-- Dashboard -->
    <div class="section active" id="dashboard">
        <div class="header">
            <h2>Dashboard</h2>
            <button class="refresh-btn" type="button" onclick="location.reload()">🔄 Refresh</button>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <div class="value"><?php echo formatPrice($stats['revenue']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Orders</h3>
                <div class="value"><?php echo (int)$stats['orders']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Products</h3>
                <div class="value"><?php echo (int)$stats['products']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Customers</h3>
                <div class="value"><?php echo (int)$stats['customers']; ?></div>
            </div>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3>Recent Orders</h3>
            </div>
            <table>
                <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($recentOrders)): ?>
                    <tr><td colspan="6" style="text-align:center;color:#999;padding:40px;">No orders yet</td></tr>
                <?php else: ?>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td><?php echo formatDate($order['created_at']); ?></td>
                            <td><?php echo formatPrice($order['total']); ?></td>
                            <td><?php echo formatStatus($order['status']); ?></td>
                            <td>
                                <button class="btn btn-small btn-primary" type="button"
                                        onclick="viewOrder('<?php echo htmlspecialchars($order['order_number']); ?>')">View</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Orders -->
    <div class="section" id="orders">
        <div class="header">
            <h2>Orders Management</h2>
            <button class="refresh-btn" type="button" onclick="location.reload()">🔄 Refresh</button>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3>All Orders</h3>
                <input type="text" class="search-bar" placeholder="Search orders..." id="orderSearch" onkeyup="searchOrders()">
            </div>

            <table id="ordersTable">
                <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Products</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($allOrders)): ?>
                    <tr><td colspan="7" style="text-align:center;color:#999;padding:40px;">No orders found</td></tr>
                <?php else: ?>
                    <?php foreach ($allOrders as $order): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td>
                                <?php
                                $productsText = $order['products'] ?: 'No items';
                                $itemCount = (int)$order['item_count'];
                                echo $itemCount > 1 ? "Multiple Items ($itemCount)" : htmlspecialchars($productsText);
                                ?>
                            </td>
                            <td><?php echo formatDate($order['created_at']); ?></td>
                            <td><?php echo formatPrice($order['total']); ?></td>
                            <td><?php echo formatStatus($order['status']); ?></td>
                            <td>
                                <div class="actions">
                                    <button class="btn btn-small btn-primary" type="button"
                                            onclick="viewOrderDetails(<?php echo (int)$order['id']; ?>)">View</button>
                                    <button class="btn btn-small btn-warning" type="button"
                                            onclick="updateOrderStatus(<?php echo (int)$order['id']; ?>, '<?php echo htmlspecialchars($order['order_number']); ?>')">Update</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Products -->
    <div class="section" id="products">
        <div class="header">
            <h2>Products</h2>
            <button class="refresh-btn" type="button" onclick="openModal('productModal'); clearProductForm();">➕ Add Product</button>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3>All Products</h3>
                <input type="text" class="search-bar" placeholder="Search products..." id="productSearch" onkeyup="searchProducts()">
            </div>

            <table id="productsTable">
                <thead>
                <tr>
                    <th>Photo</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="6" style="text-align:center;color:#999;padding:40px;">No products yet</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <div class="prod-img-wrap">
                                    <img class="img1" src="<?php echo htmlspecialchars($p['admin_image']); ?>"
                                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%23ddd%22 width=%22100%22 height=%22100%22/%3E%3C/svg%3E';">
                                    <img class="img2" src="<?php echo htmlspecialchars($p['admin_image_2']); ?>"
                                         onerror="this.src='<?php echo htmlspecialchars($p['admin_image']); ?>';">
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td>₪ <?php echo number_format((float)$p['price'], 2); ?></td>
                            <td><?php echo (int)$p['stock']; ?></td>
                            <td><?php echo htmlspecialchars($p['status'] ?? 'in_stock'); ?></td>
                            <td>
                                <div class="actions">
                                    <button class="btn btn-small btn-primary" type="button"
                                            data-product="<?php echo htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                            onclick="editProductFromBtn(this)">Edit</button>

                                    <button class="btn btn-small btn-warning" type="button"
                                            onclick="quickStock(<?php echo (int)$p['id']; ?>)">Stock</button>

                                    <button class="btn btn-small btn-danger" type="button"
                                            data-id="<?php echo (int)$p['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                            onclick="deleteProductFromBtn(this)">Delete</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Customers (from customers table) -->
    <div class="section" id="customers">
        <div class="header">
            <h2>Customers</h2>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3>All Customers</h3>
                <input type="text" class="search-bar" placeholder="Search customers..." id="customerSearch" onkeyup="searchCustomers()">
            </div>

            <table id="customersTable">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Orders</th>
                    <th>Total Spent</th>
                    <th>Joined</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#999;padding:40px;">No customers yet</td></tr>
                <?php else: ?>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($customer['email']); ?></td>
                            <td><?php echo (int)$customer['total_orders']; ?></td>
                            <td><?php echo formatPrice($customer['total_spent']); ?></td>
                            <td><?php echo formatDate($customer['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Users -->
    <div class="section" id="users">
        <div class="header">
            <h2>Users</h2>
            <button class="refresh-btn" type="button" onclick="openModal('userModal'); clearUserForm();">➕ Add User</button>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3>All Users</h3>
                <input type="text" class="search-bar" placeholder="Search users..." id="userSearch" onkeyup="searchUsers()">
                <button class="btn btn-primary btn-small" type="button" onclick="loadUsers()">Reload</button>
            </div>

            <table id="usersTable">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Verified</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody id="usersBody">
                <tr><td colspan="5" style="text-align:center;color:#999;padding:40px;">Click Reload</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Settings -->
    <div class="section" id="settings">
        <div class="header">
            <h2>Settings</h2>
        </div>

        <div class="table-container">
            <div class="modal-body">
                <div class="form-group">
                    <label>Store Name</label>
                    <input type="text" value="PALIROOTS">
                </div>
                <div class="form-group">
                    <label>Store Email</label>
                    <input type="email" value="info@paliroots.com">
                </div>
                <div class="form-group">
                    <label>Currency</label>
                    <select>
                        <option>NIS (₪)</option>
                        <option>USD ($)</option>
                        <option>EUR (€)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Free Shipping Threshold</label>
                    <input type="number" value="788">
                </div>
                <button class="btn btn-primary" type="button">Save Settings</button>
            </div>
        </div>
    </div>
</div>

<!-- MODALS -->
<div class="modal" id="orderModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalOrderTitle">Order Details</h3>
            <button class="modal-close" type="button" onclick="closeModal('orderModal')">×</button>
        </div>
        <div class="modal-body" id="modalOrderContent">Loading...</div>
    </div>
</div>

<div class="modal" id="statusModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="statusModalTitle">Update Order Status</h3>
            <button class="modal-close" type="button" onclick="closeModal('statusModal')">×</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label for="newStatus">Select New Status</label>
                <select id="newStatus">
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="shipped">Shipped</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" type="button" onclick="closeModal('statusModal')">Cancel</button>
            <button class="btn btn-success" type="button" id="saveStatusBtn">Update Status</button>
        </div>
    </div>
</div>

<div class="modal" id="productModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="productModalTitle">Add Product</h3>
            <button class="modal-close" type="button" onclick="closeModal('productModal')">×</button>
        </div>

        <div class="modal-body">
            <form id="productForm" enctype="multipart/form-data">
                <input type="hidden" name="id" id="prod_id">

                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" id="prod_name" required>
                </div>

                <div class="form-group">
                    <label>SKU</label>
                    <input type="text" name="sku" id="prod_sku" placeholder="ex: JACKET-038">
                    <div class="hint">Unique product code</div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="prod_description" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label>Sizes (comma separated)</label>
                    <input type="text" name="sizes" id="prod_sizes" placeholder="S, M, L, XL">
                    <div class="hint">Leave empty for "One Size"</div>
                </div>

                <div class="form-group">
                    <label>Price (NIS)</label>
                    <input type="number" step="0.01" name="price" id="prod_price" required>
                </div>

                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" id="prod_stock" required>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="prod_status">
                        <option value="in_stock">in_stock</option>
                        <option value="low_stock">low_stock</option>
                        <option value="sold_out">sold_out</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Images (JPG/PNG/WEBP)</label>
                    <input type="file" name="image_files[]" accept="image/*" multiple>
                    <div class="hint">✅ Saves to uploads/products/ (DB stores relative path)</div>
                </div>
            </form>
        </div>

        <div class="modal-footer">
            <button class="btn btn-primary" type="button" onclick="closeModal('productModal')">Cancel</button>
            <button class="btn btn-success" type="button" onclick="saveProduct()">Save</button>
        </div>
    </div>
</div>

<!-- User Modal -->
<div class="modal" id="userModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="userModalTitle">Add User</h3>
            <button class="modal-close" type="button" onclick="closeModal('userModal')">×</button>
        </div>

        <div class="modal-body">
            <div class="form-group">
                <label>Email</label>
                <input type="email" id="user_email" placeholder="user@email.com">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="text" id="user_password" placeholder="min 6 characters">
                <div class="hint">سيتم تشفيره بـ password_hash</div>
            </div>

            <div class="form-group">
                <label>Role</label>
                <select id="user_role">
                    <option value="customer">customer</option>
                    <option value="admin">admin</option>
                </select>
            </div>

            <div class="hint">✅ This adds to table: <strong>users</strong> (role admin/customer)</div>
        </div>

        <div class="modal-footer">
            <button class="btn btn-primary" type="button" onclick="closeModal('userModal')">Cancel</button>
            <button class="btn btn-success" type="button" onclick="addUser()">Add</button>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.sidebar-menu li').forEach(item => {
        item.addEventListener('click', function() {
            document.querySelectorAll('.sidebar-menu li').forEach(li => li.classList.remove('active'));
            document.querySelectorAll('.section').forEach(section => section.classList.remove('active'));
            this.classList.add('active');
            document.getElementById(this.getAttribute('data-section')).classList.add('active');

            if (this.getAttribute('data-section') === 'users') {
                loadUsers();
            }
        });
    });

    function openModal(modalId) { document.getElementById(modalId).classList.add('active'); }
    function closeModal(modalId) { document.getElementById(modalId).classList.remove('active'); }


    const SELF = window.location.pathname;
    const CSRF = <?= json_encode(csrf_token()) ?>;
    // add the CSRF token to every fetch() this page makes
    const _fetch = window.fetch.bind(window);
    window.fetch = (url, opts = {}) => {
        opts.headers = Object.assign({ 'X-CSRF-Token': CSRF }, opts.headers || {});
        return _fetch(url, opts).then(r => {
            if (r.status === 403 || r.status === 419) { alert('Your admin session expired. Please log in again.'); location.href = 'auth.php?next=admin_dashboard.php'; }
            return r;
        });
    };

    // ===== Logout =====
    function doLogout(){ window.location.href = 'logout.php'; }

    function viewOrder(orderNumber) {
        openModal('orderModal');
        document.getElementById('modalOrderTitle').textContent = 'Order ' + orderNumber;
        document.getElementById('modalOrderContent').innerHTML = 'Loading...';

        fetch(SELF + '?ajax=order_details&order=' + encodeURIComponent(orderNumber))
            .then(r => r.json())
            .then(data => data.success ? displayOrderDetails(data.order)
                : (document.getElementById('modalOrderContent').innerHTML = '<p style="color:#dc3545;">' + (data.message || 'Error') + '</p>'))
            .catch(() => document.getElementById('modalOrderContent').innerHTML = '<p style="color:#dc3545;">Error loading order.</p>');
    }

    function viewOrderDetails(orderId) {
        openModal('orderModal');
        document.getElementById('modalOrderContent').innerHTML = 'Loading...';

        fetch(SELF + '?ajax=order_details&id=' + orderId)
            .then(r => r.json())
            .then(data => data.success ? displayOrderDetails(data.order)
                : (document.getElementById('modalOrderContent').innerHTML = '<p style="color:#dc3545;">' + (data.message || 'Error') + '</p>'))
            .catch(() => document.getElementById('modalOrderContent').innerHTML = '<p style="color:#dc3545;">Error loading order.</p>');
    }

    function displayOrderDetails(order) {
        const itemsHtml = (order.items || []).map(item => `
            <tr>
                <td style="padding: 12px; border-bottom: 1px solid #f0f0f0;">
                    <div style="display:flex; gap:12px; align-items:center;">
                        <img src="${escapeHtml(item.product_image || '')}"
                             style="width:48px;height:48px;object-fit:cover;border-radius:8px;background:#f0f0f0;">
                        <div>
                            <div style="font-weight:600;">${escapeHtml(item.product_name || '')}</div>
                            <div style="color:#666;font-size:12px;">Size: ${escapeHtml(item.size || '–')} | Colour: ${escapeHtml(item.color || '–')}</div>
                        </div>
                    </div>
                </td>
                <td style="padding: 12px; border-bottom: 1px solid #f0f0f0;">${item.quantity || 0}</td>
                <td style="padding: 12px; border-bottom: 1px solid #f0f0f0;">₪ ${(parseFloat(item.price || 0)).toFixed(2)}</td>
                <td style="padding: 12px; border-bottom: 1px solid #f0f0f0;">₪ ${(parseFloat(item.subtotal || 0)).toFixed(2)}</td>
            </tr>
        `).join('');

        document.getElementById('modalOrderTitle').textContent = 'Order ' + (order.order_number || '');
        document.getElementById('modalOrderContent').innerHTML = `
            <div class="order-detail-grid">
                <div class="order-detail-item"><div class="order-detail-label">Customer</div><div class="order-detail-value">${escapeHtml(order.customer_name || '')}</div></div>
                <div class="order-detail-item"><div class="order-detail-label">Email</div><div class="order-detail-value">${escapeHtml(order.email || '')}</div></div>
                <div class="order-detail-item"><div class="order-detail-label">Phone</div><div class="order-detail-value">${escapeHtml(order.phone || 'N/A')}</div></div>
                <div class="order-detail-item"><div class="order-detail-label">Payment</div><div class="order-detail-value">${escapeHtml(order.payment_method || '')}</div></div>
                <div class="order-detail-item" style="grid-column: 1 / -1;"><div class="order-detail-label">Address</div><div class="order-detail-value">${escapeHtml(order.address)}<br>${escapeHtml(order.city)}, ${escapeHtml(order.postal_code)}<br>${escapeHtml(order.country)}</div></div>
            </div>

            <h4 style="margin: 20px 0 10px; font-size: 14px; text-transform: uppercase;">Order Items</h4>
            <table style="width:100%; border-collapse: collapse;">
                <thead style="background:#f9f9f9;">
                    <tr>
                        <th style="padding:12px; text-align:left; font-size:11px;">Product</th>
                        <th style="padding:12px; text-align:left; font-size:11px;">Qty</th>
                        <th style="padding:12px; text-align:left; font-size:11px;">Price</th>
                        <th style="padding:12px; text-align:left; font-size:11px;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>${itemsHtml}</tbody>
            </table>

            <div style="margin-top:20px; padding:20px; background:#f9f9f9; border-radius:8px;">
                <div style="display:flex; justify-content:space-between; margin-bottom:10px;"><span>Subtotal:</span><strong>₪ ${(parseFloat(order.subtotal || 0)).toFixed(2)}</strong></div>
                ${order.discount > 0 ? `<div style="display:flex; justify-content:space-between; margin-bottom:10px;"><span>Discount (${escapeHtml(order.promo_code)}):</span><strong>− ₪ ${(parseFloat(order.discount)).toFixed(2)}</strong></div>` : ''}
                <div style="display:flex; justify-content:space-between; margin-bottom:10px;"><span>Shipping:</span><strong>₪ ${(parseFloat(order.shipping || 0)).toFixed(2)}</strong></div>
                <div style="display:flex; justify-content:space-between; padding-top:10px; border-top:2px solid #ddd; font-size:16px;"><strong>Total:</strong><strong>₪ ${(parseFloat(order.total || 0)).toFixed(2)}</strong></div>
            </div>
        `;
    }

    let currentOrderId = null;
    function updateOrderStatus(orderId, orderNumber) {
        currentOrderId = orderId;
        document.getElementById('statusModalTitle').textContent = 'Update ' + orderNumber;
        openModal('statusModal');
    }

    document.getElementById('saveStatusBtn').addEventListener('click', function() {
        const newStatus = document.getElementById('newStatus').value;
        if (!currentOrderId) return alert('No order selected');

        this.textContent = 'Updating...';
        this.disabled = true;

        fetch(SELF + '?ajax=order_update_status', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ orderId: currentOrderId, status: newStatus })
        })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    alert('✓ Updated!');
                    closeModal('statusModal');
                    location.reload();
                } else {
                    alert('Error: ' + (d.message || 'Failed'));
                    this.textContent = 'Update Status';
                    this.disabled = false;
                }
            })
            .catch(() => {
                alert('Network error');
                this.textContent = 'Update Status';
                this.disabled = false;
            });
    });

    function searchOrders() {
        const filter = document.getElementById('orderSearch').value.toUpperCase();
        const tr = document.getElementById('ordersTable').getElementsByTagName('tr');
        for (let i = 1; i < tr.length; i++) {
            let found = false;
            const td = tr[i].getElementsByTagName('td');
            for (let j = 0; j < td.length; j++) {
                if ((td[j]?.textContent || '').toUpperCase().indexOf(filter) > -1) { found = true; break; }
            }
            tr[i].style.display = found ? '' : 'none';
        }
    }

    function searchCustomers() {
        const filter = document.getElementById('customerSearch').value.toUpperCase();
        const tr = document.getElementById('customersTable').getElementsByTagName('tr');
        for (let i = 1; i < tr.length; i++) {
            let found = false;
            const td = tr[i].getElementsByTagName('td');
            for (let j = 0; j < td.length; j++) {
                if ((td[j]?.textContent || '').toUpperCase().indexOf(filter) > -1) { found = true; break; }
            }
            tr[i].style.display = found ? '' : 'none';
        }
    }

    function searchProducts() {
        const filter = document.getElementById('productSearch').value.toUpperCase();
        const tr = document.getElementById('productsTable').getElementsByTagName('tr');
        for (let i = 1; i < tr.length; i++) {
            let found = false;
            const td = tr[i].getElementsByTagName('td');
            for (let j = 0; j < td.length; j++) {
                if ((td[j]?.textContent || '').toUpperCase().includes(filter)) { found = true; break; }
            }
            tr[i].style.display = found ? '' : 'none';
        }
    }

    // ===== Users =====
    function clearUserForm(){
        document.getElementById('user_email').value = '';
        document.getElementById('user_password').value = '';
        document.getElementById('user_role').value = 'customer';
    }

    function loadUsers(){
        const body = document.getElementById('usersBody');
        body.innerHTML = `<tr><td colspan="5" style="text-align:center;color:#999;padding:40px;">Loading...</td></tr>`;

        fetch(SELF + '?ajax=users_list')
            .then(r => r.json())
            .then(d => {
                if(!d.success){
                    body.innerHTML = `<tr><td colspan="5" style="text-align:center;color:#dc3545;padding:40px;">${d.message || 'Error'}</td></tr>`;
                    return;
                }
                const rows = (d.users || []).map(u => `
                    <tr>
                        <td>${u.id}</td>
                        <td>${escapeHtml(u.email || '')}</td>
                        <td>${escapeHtml(u.role || '')}</td>
                        <td>${u.is_verified == 1 ? '✅' : '❌'}</td>
                        <td>
                            <button class="btn btn-small btn-danger" type="button" onclick="deleteUser(${u.id}, '${escapeHtml(u.email || '')}')">Delete</button>
                        </td>
                    </tr>
                `).join('');

                body.innerHTML = rows || `<tr><td colspan="5" style="text-align:center;color:#999;padding:40px;">No users</td></tr>`;
            })
            .catch(()=> {
                body.innerHTML = `<tr><td colspan="5" style="text-align:center;color:#dc3545;padding:40px;">Network error</td></tr>`;
            });
    }

    function addUser(){
        const email = (document.getElementById('user_email').value || '').trim();
        const password = (document.getElementById('user_password').value || '').trim();
        const role = document.getElementById('user_role').value;

        if(!email || !password){
            alert('Please fill email + password');
            return;
        }

        fetch(SELF + '?ajax=user_add', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ email, password, role })
        })
            .then(r => r.json())
            .then(d => {
                if(d.success){
                    alert('✓ User added');
                    closeModal('userModal');
                    loadUsers();
                } else {
                    alert('❌ ' + (d.message || 'Failed'));
                }
            })
            .catch(()=> alert('Network error'));
    }

    function deleteUser(id, email){
        if(!confirm(`Delete user: ${email} ?`)) return;

        fetch(SELF + '?ajax=user_delete', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ id })
        })
            .then(r => r.json())
            .then(d => {
                if(d.success){
                    alert('✓ Deleted');
                    loadUsers();
                } else {
                    alert('❌ ' + (d.message || 'Failed'));
                }
            })
            .catch(()=> alert('Network error'));
    }

    function searchUsers(){
        const filter = (document.getElementById('userSearch').value || '').toUpperCase();
        const tr = document.getElementById('usersTable').getElementsByTagName('tr');
        for (let i = 1; i < tr.length; i++) {
            const txt = (tr[i].textContent || '').toUpperCase();
            tr[i].style.display = txt.includes(filter) ? '' : 'none';
        }
    }

    function escapeHtml(str){
        return String(str ?? '').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'","&#039;");
    }

    // ===== Products =====
    function clearProductForm(){
        document.getElementById('productModalTitle').textContent = 'Add Product';
        document.getElementById('prod_id').value = '';
        document.getElementById('prod_name').value = '';
        document.getElementById('prod_sku').value = '';
        document.getElementById('prod_description').value = '';
        document.getElementById('prod_sizes').value = 'S, M, L, XL';
        document.getElementById('prod_price').value = '';
        document.getElementById('prod_stock').value = '0';
        document.getElementById('prod_status').value = 'in_stock';
        document.querySelector('#productForm input[type="file"]').value = '';
    }

    function editProductFromBtn(btn){
        try{
            const raw = btn.getAttribute('data-product') || '{}';
            const p = JSON.parse(raw);
            editProduct(p);
        }catch(e){
            console.error(e);
            alert('❌ Product data corrupted (JSON).');
        }
    }

    function editProduct(p){
        openModal('productModal');
        document.getElementById('productModalTitle').textContent = 'Edit Product';
        document.getElementById('prod_id').value = p.id;
        document.getElementById('prod_name').value = p.name || '';
        document.getElementById('prod_price').value = p.price || '';
        document.getElementById('prod_stock').value = p.stock || 0;
        document.getElementById('prod_status').value = p.status || 'in_stock';
        document.getElementById('prod_sku').value = p.sku || '';
        document.getElementById('prod_description').value = p.description || '';

        try {
            if (p.sizes && typeof p.sizes === 'string' && p.sizes.trim().startsWith('[')) {
                const arr = JSON.parse(p.sizes);
                document.getElementById('prod_sizes').value = Array.isArray(arr) ? arr.join(', ') : '';
            } else {
                document.getElementById('prod_sizes').value = p.sizes || '';
            }
        } catch {
            document.getElementById('prod_sizes').value = p.sizes || '';
        }

        document.querySelector('#productForm input[type="file"]').value = '';
    }

    function saveProduct(){
        const form = document.getElementById('productForm');
        const fd = new FormData(form);

        fetch(SELF + '?ajax=product_save', { method:'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if(d.success){
                    alert('✓ Product saved successfully!');
                    location.reload();
                } else {
                    alert('❌ Error: ' + (d.message || 'Failed to save product'));
                }
            })
            .catch(err => {
                console.error(err);
                alert('❌ Network error. Please try again.');
            });
    }

    function deleteProductFromBtn(btn){
        const id = parseInt(btn.getAttribute('data-id') || '0');
        const name = btn.getAttribute('data-name') || '';
        deleteProduct(id, name, btn);
    }

    function deleteProduct(id, name, btn){
        if(!confirm(`⚠️ Delete product: ${name}?\n\nThis action cannot be undone.`)) return;

        const originalText = btn.textContent;
        btn.textContent = 'Deleting...';
        btn.disabled = true;

        fetch(SELF + '?ajax=product_delete', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ id: id })
        })
            .then(r => r.json())
            .then(d => {
                if(d.success){
                    alert('✓ ' + (d.message || 'Product deleted successfully'));
                    location.reload();
                } else {
                    alert('❌ Error: ' + (d.message || 'Failed to delete'));
                    btn.textContent = originalText;
                    btn.disabled = false;
                }
            })
            .catch(err => {
                console.error(err);
                alert('❌ Network error');
                btn.textContent = originalText;
                btn.disabled = false;
            });
    }

    function quickStock(productId){
        const val = prompt("Enter new stock quantity:");
        if(val === null) return;

        const stock = parseInt(val);
        if(isNaN(stock) || stock < 0) {
            alert('❌ Please enter a valid number');
            return;
        }

        fetch(SELF + '?ajax=product_stock', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ id: productId, stock: stock })
        })
            .then(r => r.json())
            .then(d => {
                if(d.success){
                    alert('✓ Stock updated successfully');
                    location.reload();
                } else {
                    alert('❌ Error: ' + (d.message || 'Failed'));
                }
            })
            .catch(() => alert('❌ Network error'));
    }

    // close modal on outside click
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.active').forEach(m => m.classList.remove('active'));
        }
    });

</script>

</body>
</html>
