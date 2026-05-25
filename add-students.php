<?php
session_start();
include('includes/dbconnection.php');
include('includes/auth_guard.php');

$pageTitle = 'Add Student';
include_once('includes/header.php');

if (isset($_POST['submit'])) {
    $alertJs = ''; // will hold a Swal call if we need to abort

    // --- Sanitize inputs ---
    $stuname   = trim($_POST['stuname']   ?? '');
    $stuemail  = trim($_POST['stuemail']  ?? '');
    $stuclass  = trim($_POST['stuclass']  ?? '');
    $gender    = trim($_POST['gender']    ?? '');
    $dob       = trim($_POST['dob']       ?? '');
    $stuid     = trim($_POST['stuid']     ?? '');
    $fname     = trim($_POST['fname']     ?? '');
    $mname     = trim($_POST['mname']     ?? '');
    $connum    = trim($_POST['connum']    ?? '');
    $altconnum = trim($_POST['altconnum'] ?? '');
    $address   = trim($_POST['address']   ?? '');
    $uname     = trim($_POST['uname']     ?? '');

    // --- Validate email ---
    if (!filter_var($stuemail, FILTER_VALIDATE_EMAIL)) {
        $alertJs = 'Swal.fire({icon:"error",title:"Invalid Email",text:"Please enter a valid email address.",confirmButtonColor:"#4F46E5"});';
    }

    // --- Check uniqueness (username OR student ID) ---
    if (!$alertJs) {
        $ret   = "SELECT ID FROM tblstudent WHERE UserName = :uname OR StuID = :stuid";
        $query = $dbh->prepare($ret);
        $query->bindParam(':uname', $uname, PDO::PARAM_STR);
        $query->bindParam(':stuid', $stuid, PDO::PARAM_STR);
        $query->execute();
        if ($query->rowCount() > 0) {
            $alertJs = 'Swal.fire({icon:"warning",title:"Duplicate Entry",text:"Username or Student ID already exists.",confirmButtonColor:"#4F46E5"});';
        }
    }

    // --- Validate image upload ---
    $imageName = $_FILES['image']['name']     ?? '';
    $imageTmp  = $_FILES['image']['tmp_name'] ?? '';
    $imageErr  = $_FILES['image']['error']    ?? UPLOAD_ERR_NO_FILE;

    if (!$alertJs && ($imageErr !== UPLOAD_ERR_OK || $imageName === '')) {
        $alertJs = 'Swal.fire({icon:"error",title:"Upload Error",text:"Please select a valid image file.",confirmButtonColor:"#4F46E5"});';
    }

    // Extension check via pathinfo()
    $ext         = '';
    $newImageName = '';
    if (!$alertJs) {
        $ext         = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($ext, $allowedExts, true)) {
            $alertJs = 'Swal.fire({icon:"error",title:"Invalid Format",text:"Only jpg, jpeg, png, gif are allowed.",confirmButtonColor:"#4F46E5"});';
        }
    }

    // MIME type check
    if (!$alertJs) {
        $finfo        = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType     = finfo_file($finfo, $imageTmp);
        finfo_close($finfo);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($mimeType, $allowedMimes, true)) {
            $alertJs = 'Swal.fire({icon:"error",title:"Invalid File",text:"File content does not match an allowed image type.",confirmButtonColor:"#4F46E5"});';
        }
    }

    // Move uploaded file
    if (!$alertJs) {
        $newImageName = bin2hex(random_bytes(16)) . '_' . time() . '.' . $ext;
        $uploadDir    = __DIR__ . '/images/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        if (!move_uploaded_file($imageTmp, $uploadDir . $newImageName)) {
            $alertJs = 'Swal.fire({icon:"error",title:"Upload Failed",text:"Could not save the image. Check folder permissions.",confirmButtonColor:"#4F46E5"});';
        }
    }

    if ($alertJs) {
        echo "<script>{$alertJs}</script>";
    } else {
        // Hash password only when we are actually going to insert
        $password = password_hash($_POST['password'] ?? '', PASSWORD_BCRYPT);

        $sql = "INSERT INTO tblstudent
                    (StudentName, StudentEmail, StudentClass, Gender, DOB, StuID,
                     FatherName, MotherName, ContactNumber, AltenateNumber, Address,
                     UserName, Password, Image)
                VALUES
                    (:stuname, :stuemail, :stuclass, :gender, :dob, :stuid,
                     :fname, :mname, :connum, :altconnum, :address,
                     :uname, :password, :image)";
        $query = $dbh->prepare($sql);
        $query->execute([
            ':stuname'   => $stuname,
            ':stuemail'  => $stuemail,
            ':stuclass'  => $stuclass,
            ':gender'    => $gender,
            ':dob'       => $dob,
            ':stuid'     => $stuid,
            ':fname'     => $fname,
            ':mname'     => $mname,
            ':connum'    => $connum,
            ':altconnum' => $altconnum,
            ':address'   => $address,
            ':uname'     => $uname,
            ':password'  => $password,
            ':image'     => $newImageName,
        ]);

        if ($dbh->lastInsertId() > 0) {
            echo '<script>
                Swal.fire({
                    title:"Success!",
                    text:"Student has been added successfully.",
                    icon:"success",
                    confirmButtonColor:"#4F46E5",
                    confirmButtonText:"OK"
                }).then(() => { window.location.href = "add-students.php"; });
            </script>';
        } else {
            echo '<script>Swal.fire({icon:"error",title:"Error",text:"Something went wrong. Please try again.",confirmButtonColor:"#4F46E5"});</script>';
        }
    }
}
?>

<div class="px-6 py-4">
  <!-- Page Header -->
  <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6" data-aos="fade-down">
    <div>
      <nav class="flex mt-2" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 md:space-x-2">
          <li class="inline-flex items-center">
            <a href="dashboard.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-primary">
              <i class="fas fa-home mr-2"></i> Dashboard
            </a>
          </li>
          <li aria-current="page">
            <div class="flex items-center">
              <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
              <span class="text-sm font-medium text-primary">Add Student</span>
            </div>
          </li>
        </ol>
      </nav>
    </div>
    <a href="manage-students.php" class="mt-4 md:mt-0 inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors">
      <i class="fas fa-list mr-2"></i> View All Students
    </a>
  </div>

  <!-- Form Card -->
  <div class="bg-white rounded-xl shadow-sm overflow-hidden" data-aos="fade-up">
    <div class="px-6 py-4 border-b">
      <div class="flex items-center">
        <div class="p-2 bg-blue-100 text-blue-600 rounded-lg mr-4">
          <i class="fas fa-user-graduate text-xl"></i>
        </div>
        <div>
          <h3 class="text-lg font-semibold text-gray-800">Student Registration Form</h3>
          <p class="text-sm text-gray-500">Fill in all required details to register a new student</p>
        </div>
      </div>
    </div>

    <form class="p-6" method="post" enctype="multipart/form-data">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="md:col-span-2">
          <h4 class="text-md font-semibold text-gray-700 mb-3 border-b pb-2">Basic Information</h4>
        </div>

        <div>
          <label for="stuname" class="block text-sm font-medium text-gray-700 mb-1">Full Name*</label>
          <div class="relative">
            <input type="text" name="stuname" id="stuname" required
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
              placeholder="Enter student's full name">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-user text-gray-400"></i></div>
          </div>
        </div>

        <div>
          <label for="stuemail" class="block text-sm font-medium text-gray-700 mb-1">Email*</label>
          <div class="relative">
            <input type="email" name="stuemail" id="stuemail" required
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
              placeholder="student@example.com">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-envelope text-gray-400"></i></div>
          </div>
        </div>

        <div>
          <label for="stuclass" class="block text-sm font-medium text-gray-700 mb-1">Class*</label>
          <div class="relative">
            <select name="stuclass" id="stuclass" required
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary appearance-none transition-all">
              <option value="" disabled selected>Select Class</option>
              <?php
                $sql2   = "SELECT * FROM tblclass";
                $query2 = $dbh->prepare($sql2);
                $query2->execute();
                foreach ($query2->fetchAll(PDO::FETCH_OBJ) as $row1) {
                    echo '<option value="' . htmlspecialchars($row1->ID) . '">'
                       . htmlspecialchars($row1->ClassName) . ' '
                       . htmlspecialchars($row1->Section)
                       . '</option>';
                }
              ?>
            </select>
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-layer-group text-gray-400"></i></div>
          </div>
        </div>

        <div>
          <label for="gender" class="block text-sm font-medium text-gray-700 mb-1">Gender*</label>
          <div class="relative">
            <select name="gender" id="gender" required
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary appearance-none transition-all">
              <option value="" disabled selected>Select Gender</option>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
            </select>
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-venus-mars text-gray-400"></i></div>
          </div>
        </div>

        <div>
          <label for="dob" class="block text-sm font-medium text-gray-700 mb-1">Date of Birth*</label>
          <input type="date" name="dob" id="dob" required
            class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all">
        </div>

        <div>
          <label for="stuid" class="block text-sm font-medium text-gray-700 mb-1">Student ID*</label>
          <div class="relative">
            <input type="text" name="stuid" id="stuid" required
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
              placeholder="Enter student ID">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-id-card text-gray-400"></i></div>
          </div>
        </div>

        <div>
          <label for="image" class="block text-sm font-medium text-gray-700 mb-1">Student Photo*</label>
          <input type="file" name="image" id="image" required accept=".jpg,.jpeg,.png,.gif"
            class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-primary hover:file:bg-blue-100">
          <p class="mt-1 text-xs text-gray-500">Allowed formats: jpg, jpeg, png, gif (max 5MB)</p>
        </div>

        <div class="md:col-span-2 mt-4">
          <h4 class="text-md font-semibold text-gray-700 mb-3 border-b pb-2">Parent/Guardian Information</h4>
        </div>

        <div>
          <label for="fname" class="block text-sm font-medium text-gray-700 mb-1">Father's Name*</label>
          <div class="relative">
            <input type="text" name="fname" id="fname" required
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
              placeholder="Enter father's name">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-male text-gray-400"></i></div>
          </div>
        </div>

        <div>
          <label for="mname" class="block text-sm font-medium text-gray-700 mb-1">Mother's Name*</label>
          <div class="relative">
            <input type="text" name="mname" id="mname" required
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
              placeholder="Enter mother's name">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-female text-gray-400"></i></div>
          </div>
        </div>

        <div>
          <label for="connum" class="block text-sm font-medium text-gray-700 mb-1">Contact Number*</label>
          <div class="relative">
            <input type="tel" name="connum" id="connum" required pattern="[0-9]{10}" maxlength="10"
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
              placeholder="10-digit mobile number">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-phone text-gray-400"></i></div>
          </div>
        </div>

        <div>
          <label for="altconnum" class="block text-sm font-medium text-gray-700 mb-1">Alternate Contact</label>
          <div class="relative">
            <input type="tel" name="altconnum" id="altconnum" pattern="[0-9]{10}" maxlength="10"
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
              placeholder="10-digit mobile number">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-phone-alt text-gray-400"></i></div>
          </div>
        </div>

        <div class="md:col-span-2">
          <label for="address" class="block text-sm font-medium text-gray-700 mb-1">Address*</label>
          <textarea name="address" id="address" rows="3" required
            class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
            placeholder="Enter complete address"></textarea>
        </div>

        <div class="md:col-span-2 mt-4">
          <h4 class="text-md font-semibold text-gray-700 mb-3 border-b pb-2">Login Credentials</h4>
        </div>

        <div>
          <label for="uname" class="block text-sm font-medium text-gray-700 mb-1">Username*</label>
          <div class="relative">
            <input type="text" name="uname" id="uname" required
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
              placeholder="Choose a username">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"><i class="fas fa-user-circle text-gray-400"></i></div>
          </div>
          <p class="mt-1 text-xs text-gray-500">Must be unique across all students</p>
        </div>

        <div>
          <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password*</label>
          <div class="relative">
            <input type="password" name="password" id="password" required minlength="6"
              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary transition-all"
              placeholder="Minimum 6 characters">
            <button type="button" onclick="togglePwd()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-primary">
              <i class="fas fa-eye" id="pwdEye"></i>
            </button>
          </div>
        </div>

        <div class="md:col-span-2 flex justify-end space-x-3 pt-4 border-t mt-6">
          <button type="reset" class="px-6 py-2.5 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
            <i class="fas fa-eraser mr-2"></i> Reset Form
          </button>
          <button type="submit" name="submit" class="px-6 py-2.5 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors flex items-center">
            <i class="fas fa-user-plus mr-2"></i> Register Student
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
    function togglePwd() {
        const f = document.getElementById('password');
        const i = document.getElementById('pwdEye');
        f.type = f.type === 'password' ? 'text' : 'password';
        i.classList.toggle('fa-eye');
        i.classList.toggle('fa-eye-slash');
    }
    // Digit-only enforcement for phone fields
    ['connum', 'altconnum'].forEach(id => {
        document.getElementById(id).addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '');
        });
    });
</script>

<?php include_once('includes/footer.php'); ?>
