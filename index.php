<?php
session_start();
include('includes/db/db.php');
function flash($msg) {
    $_SESSION['flash'] = $msg;
}
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $m = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $m;
    }
    return null;
}

// 1. إضافة موظف
if (isset($_POST['add_employee'])) {
    $name     = $_POST['name'];
    $salary   = $_POST['salary'];
    $position = $_POST['position'];
    $status   = $_POST['status'];
    $sql = "INSERT INTO employees (name,salary,position,status) VALUES ('$name','$salary','$position','$status')";
    mysqli_query($conn,$sql)
        ? flash("✅ تم إضافة الموظف بنجاح!")
        : flash("❌ فشل إضافة الموظف!");
    header('Location: index.php'); exit;
}

// 2. تعديل موظف (عن طريق الاسم)
if (isset($_POST['edit_employee'])) {
    $old_name = $_POST['old_name'];
    $r = mysqli_query($conn,"SELECT id FROM employees WHERE name='$old_name' LIMIT 1");
    if ($row = mysqli_fetch_assoc($r)) {
        $id       = $row['id'];
        $name     = $_POST['name'];
        $salary   = $_POST['salary'];
        $position = $_POST['position'];
        $status   = $_POST['status'];
        $sql = "UPDATE employees SET name='$name',salary='$salary',position='$position',status='$status' WHERE id=$id";
        mysqli_query($conn,$sql)
            ? flash("✅ تم تعديل بيانات الموظف '$old_name'!")
            : flash("❌ فشل تعديل البيانات!");
    } else {
        flash("⚠️ لم يتم العثور على موظف بالاسم '$old_name'.");
    }
    header('Location: index.php'); exit;
}

if (isset($_POST['delete_employee'])) {
    $name = $_POST['employee_name'];
    $r = mysqli_query($conn,"SELECT id FROM employees WHERE name='$name' LIMIT 1");
    if ($row = mysqli_fetch_assoc($r)) {
        $id = $row['id'];
        mysqli_query($conn,"DELETE FROM attendance WHERE employee_id=$id");
        mysqli_query($conn,"DELETE FROM leaves     WHERE employee_id=$id");
        mysqli_query($conn,"DELETE FROM employees  WHERE id=$id")
            ? flash("✅ تم حذف الموظف '$name' وجميع سجلاته!")
            : flash("❌ فشل حذف الموظف!");
    } else {
        flash("⚠️ لم يتم العثور على موظف بالاسم '$name'.");
    }
    header('Location: index.php'); exit;
}

// 4. تصفير الحسابات
if (isset($_POST['reset_all'])) {
    mysqli_query($conn,"DELETE FROM attendance");
    mysqli_query($conn,"DELETE FROM leaves");
    flash("✅ تم تصفير جميع الحسابات!");
    header('Location: index.php'); exit;
}

// 5. تسجيل حضور/غياب
if (isset($_POST['attendance'])) {
    $eid    = $_POST['employee_id'];
    $status = $_POST['status'];
    $date   = date('Y-m-d');
    $chk = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM attendance WHERE employee_id=$eid AND date='$date'"))[0];
    if (!$chk) {
        mysqli_query($conn,"INSERT INTO attendance(employee_id,status,date) VALUES($eid,'$status','$date')");
        flash("✅ تم تسجيل '$status'");
    } else {
        flash("⚠️ هذا الموظف سجل اليوم بالفعل");
    }
    header('Location: index.php'); exit;
}

function calc($eid) {
    global $conn;
    $e = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM employees WHERE id=$eid"));
    $salary = $e['salary'];
    $m = date('m'); $y = date('Y');
    $present = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM attendance WHERE employee_id=$eid AND status='present' AND MONTH(date)=$m AND YEAR(date)=$y"))[0];
    $absent  = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM attendance WHERE employee_id=$eid AND status='absent'  AND MONTH(date)=$m AND YEAR(date)=$y"))[0];
    $leaves = 0;
    $res = mysqli_query($conn,"SELECT start_date,end_date FROM leaves WHERE employee_id=$eid AND MONTH(start_date)=$m AND YEAR(start_date)=$y");
    while($r=mysqli_fetch_assoc($res)){
        $sd=strtotime($r['start_date']); $ed=strtotime($r['end_date']);
        $leaves += (floor(($ed-$sd)/(60*60*24))+1);
    }
    $dr = $salary/30;
    $deductions = ($absent+$leaves)*$dr;
    $final = round($salary - $deductions,2);
    return compact('e','present','absent','leaves','deductions','final');
}

$invoice = null;
if (isset($_GET['invoice_id'])) {
    $invoice = calc((int)$_GET['invoice_id']);
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>نظام إدارة الموظفين</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <style>
    body{background:#f4f6f9;}
    .flash{position:fixed;top:20px;left:50%;transform:translateX(-50%);z-index:1000;}
    .card-hover:hover{transform:scale(1.03);transition:0.3s;}
    .form-container{background:#fff;border-radius:8px;padding:20px;box-shadow:0 4px 8px rgba(0,0,0,0.1);}
    #invoice-img-button {margin-top:15px;}
  </style>
</head>
<body>

<div class="container py-4">
  <h1 class="text-center text-primary mb-4">نظام إدارة الموظفين</h1>
  <?php if($msg=get_flash()): ?>
    <div class="alert alert-success flash"><?php echo $msg ?></div>
  <?php endif ?>

  <!-- إدارة الموظفين -->
  <div class="row g-4 mb-5">
    <!-- إضافة -->
    <div class="col-md-4">
      <div class="form-container">
        <h4>إضافة موظف</h4>
        <form method="POST">
          <input class="form-control mb-2" name="name" placeholder="الاسم" required>
          <input class="form-control mb-2" name="salary" type="number" placeholder="الراتب" required>
          <input class="form-control mb-2" name="position" placeholder="المسمى الوظيفي" required>
          <select class="form-select mb-3" name="status">
            <option value="active">نشط</option><option value="inactive">غير نشط</option>
          </select>
          <button class="btn btn-primary w-100" name="add_employee">إضافة</button>
        </form>
      </div>
    </div>
    <!-- تعديل -->
    <div class="col-md-4">
      <div class="form-container">
        <h4>تعديل موظف (بالاسم)</h4>
        <form method="POST">
          <input class="form-control mb-2" name="old_name" placeholder="الاسم الحالي" required>
          <input class="form-control mb-2" name="name" placeholder="الاسم الجديد" required>
          <input class="form-control mb-2" name="salary" type="number" placeholder="الراتب الجديد" required>
          <input class="form-control mb-2" name="position" placeholder="المسمى الوظيفي الجديد" required>
          <select class="form-select mb-3" name="status">
            <option value="active">نشط</option><option value="inactive">غير نشط</option>
          </select>
          <button class="btn btn-warning w-100" name="edit_employee">تعديل</button>
        </form>
      </div>
    </div>
    <!-- حذف -->
    <div class="col-md-4">
      <div class="form-container">
        <h4>حذف موظف (بالاسم)</h4>
        <form method="POST">
          <select class="form-select mb-3" name="employee_name" required>
            <option value="">اختر الموظف...</option>
            <?php
              $emps = mysqli_query($conn,"SELECT name FROM employees ORDER BY name");
              while($e=mysqli_fetch_assoc($emps)){
                echo "<option>".htmlspecialchars($e['name'])."</option>";
              }
            ?>
          </select>
          <button class="btn btn-danger w-100 mb-3" name="delete_employee">حذف</button>
        </form>
        <form method="POST">
          <button class="btn btn-secondary w-100" name="reset_all">تصفير الحسابات</button>
        </form>
      </div>
    </div>
  </div>

  <!-- حضور/غياب اليومي -->
  <h2 class="text-secondary mb-3">تسجيل الحضور/الغياب</h2>
  <div class="row g-3 mb-5">
    <?php
      $today=date('Y-m-d');
      $emps=mysqli_query($conn,"SELECT * FROM employees WHERE status='active' ORDER BY name");
      while($r=mysqli_fetch_assoc($emps)):
        $did=mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM attendance WHERE employee_id={$r['id']} AND date='$today'"))[0];
    ?>
      <div class="col-md-3">
        <div class="card card-hover">
          <div class="card-body text-center">
            <h5><?php echo $r['name'] ?></h5>
            <?php if(!$did): ?>
              <form method="POST">
                <input type="hidden" name="employee_id" value="<?php echo $r['id'] ?>">
                <select class="form-select mb-2" name="status">
                  <option value="present">حضور</option>
                  <option value="absent">غياب</option>
                </select>
                <button class="btn btn-success btn-sm" name="attendance">تسجيل</button>
              </form>
            <?php else: ?>
              <span class="badge bg-info">مسجل</span>
            <?php endif ?>
          </div>
        </div>
      </div>
    <?php endwhile ?>
  </div>

  <!-- فاتورة الرواتب -->
  <h2 class="text-secondary mb-3">فاتورة راتب موظف</h2>
  <form class="d-flex mb-4" method="GET">
    <select class="form-select me-2" name="invoice_id" required>
      <option value="">اختر موظفاً...</option>
      <?php
        $emps=mysqli_query($conn,"SELECT id,name FROM employees ORDER BY name");
        while($e=mysqli_fetch_assoc($emps)){
          $sel = (isset($_GET['invoice_id'])&&$_GET['invoice_id']==$e['id'])?'selected':'';
          echo "<option value='{$e['id']}' $sel>".htmlspecialchars($e['name'])."</option>";
        }
      ?>
    </select>
    <button class="btn btn-primary">عرض الفاتورة</button>
  </form>

  <?php if($invoice):
      $e=$invoice['e'];
  ?>
    <div id="invoice-card" class="card invoice">
      <div class="card-body">
        <h3 class="card-title mb-4">فاتورة راتب: <?php echo $e['name'] ?></h3>
        <table class="table">
          <tr><th>الراتب الشهري</th><td><?php echo $e['salary'] ?> ج.م</td></tr>
          <tr><th>أيام الحضور</th><td><?php echo $invoice['present'] ?> يوم</td></tr>
          <tr><th>أيام الغياب</th><td><?php echo $invoice['absent'] ?> يوم</td></tr>
          <tr><th>أيام الإجازات</th><td><?php echo $invoice['leaves'] ?> يوم</td></tr>
          <tr><th>الخصومات</th><td><?php echo round($invoice['deductions'],2) ?> ج.م</td></tr>
          <tr class="fw-bold"><th>الراتب النهائي</th><td><?php echo $invoice['final'] ?> ج.م</td></tr>
        </table>
        <button id="invoice-img-button" class="btn btn-outline-secondary">تحميل الفاتورة</button>
      </div>
    </div>
  <?php endif ?>

</div>


<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
  document.getElementById('invoice-img-button')?.addEventListener('click', function(){
    const card = document.getElementById('invoice-card');
    html2canvas(card).then(canvas => {
      canvas.toBlob(function(blob) {
        const link = document.createElement('a');
        link.download = 'invoice_<?php echo $e['name'] ?>.png';
        link.href = URL.createObjectURL(blob);
        link.click();
      });
    });
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
