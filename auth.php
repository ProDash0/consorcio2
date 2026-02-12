<?php
session_start();

define('USERS_FILE', __DIR__ . '/users.json');

function getUsers() {
    if (!file_exists(USERS_FILE)) {
        return [];
    }
    $data = file_get_contents(USERS_FILE);
    return json_decode($data, true) ?: [];
}

function saveUsers($users) {
    file_put_contents(USERS_FILE, json_encode($users, JSON_PRETTY_PRINT));
}

function registerUser($username, $password, $fullname = '', $kyc = [], $financial = []) {
    $users = getUsers();
    foreach ($users as $user) {
        if ($user['username'] === $username) {
            return ["success" => false, "message" => "Usuário já existe."];
        }
    }
    
    $users[] = [
        "username" => $username,
        "password" => password_hash($password, PASSWORD_BCRYPT),
        "fullname" => $fullname,
        "kyc" => $kyc, // selfie, front, back
        "financial" => $financial, // income, vehicle_type, vehicle_value, down_payment, term
        "status" => "Pendente",
        "created_at" => date('Y-m-d H:i:s')
    ];
    
    saveUsers($users);
    return ["success" => true, "message" => "Registro realizado com sucesso!"];
}

function loginUser($username, $password) {
    $users = getUsers();
    foreach ($users as $user) {
        if ($user['username'] === $username) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user'] = $username;
                $_SESSION['logged_in'] = true;
                return ["success" => true, "message" => "Login realizado!"];
            }
        }
    }
    return ["success" => false, "message" => "Usuário ou senha inválidos."];
}

function deleteUser($username) {
    $users = getUsers();
    $newUsers = [];
    foreach ($users as $user) {
        if ($user['username'] === $username) {
            // Delete associated files
            if (isset($user['kyc'])) {
                foreach ($user['kyc'] as $file) {
                    $filepath = __DIR__ . '/' . $file;
                    if (!empty($file) && file_exists($filepath)) {
                        unlink($filepath);
                    }
                }
            }
        } else {
            $newUsers[] = $user;
        }
    }
    saveUsers($newUsers);
    return ["success" => true, "message" => "Usuário e documentos removidos."];
}

function updateUserStatus($username, $newStatus) {
    $users = getUsers();
    foreach ($users as &$user) {
        if ($user['username'] === $username) {
            $user['status'] = $newStatus;
            saveUsers($users);
            return ["success" => true, "message" => "Status atualizado."];
        }
    }
    return ["success" => false, "message" => "Usuário não encontrado."];
}

function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function logout() {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($action === 'register') {
        $fullname = $_POST['fullname'] ?? '';
        $username = $_POST['username'] ?? ''; // Ensure we have username for filenames
        
        $kyc_input = [
            "selfie" => $_POST['kyc_selfie'] ?? '',
            "front" => $_POST['kyc_front'] ?? '',
            "back" => $_POST['kyc_back'] ?? ''
        ];

        // Save images to 'fotos' folder
        $fotos_dir = __DIR__ . '/fotos';
        if (!is_dir($fotos_dir)) {
            mkdir($fotos_dir, 0777, true);
        }

        $kyc = [];
        foreach ($kyc_input as $key => $base64_data) {
            if (!empty($base64_data) && strpos($base64_data, 'base64,') !== false) {
                $data = explode(',', $base64_data);
                if (isset($data[1])) {
                    $filename = $username . '_' . $key . '.jpg';
                    $filepath = $fotos_dir . '/' . $filename;
                    file_put_contents($filepath, base64_decode($data[1]));
                    $kyc[$key] = 'fotos/' . $filename;
                }
            } else {
                $kyc[$key] = '';
            }
        }
        
        $financial = [
            "renda" => $_POST['renda'] ?? '',
            "veiculo_tipo" => $_POST['veiculo_tipo'] ?? '',
            "veiculo_valor" => $_POST['veiculo_valor'] ?? '',
            "entrada" => $_POST['entrada'] ?? '',
            "prazo" => $_POST['prazo'] ?? ''
        ];
        
        // Validate simple captcha
        $captcha = $_POST['captcha'] ?? '';
        if (empty($captcha) || $captcha !== 'verified') {
            echo json_encode(["success" => false, "message" => "Por favor, verifique que você não é um robô."]);
            exit;
        }
        
        echo json_encode(registerUser($username, $password, $fullname, $kyc, $financial));
    } elseif ($action === 'update_kyc') {
        $username = $_SESSION['user'] ?? '';
        if (empty($username)) {
            echo json_encode(["success" => false, "message" => "Sessão expirada."]);
            exit;
        }

        $kyc_input = [
            "selfie" => $_POST['kyc_selfie'] ?? '',
            "front" => $_POST['kyc_front'] ?? '',
            "back" => $_POST['kyc_back'] ?? ''
        ];

        $fotos_dir = __DIR__ . '/fotos';
        if (!is_dir($fotos_dir)) {
            mkdir($fotos_dir, 0777, true);
        }

        $kyc = [];
        foreach ($kyc_input as $key => $base64_data) {
            if (!empty($base64_data) && strpos($base64_data, 'base64,') !== false) {
                $data = explode(',', $base64_data);
                if (isset($data[1])) {
                    $filename = $username . '_' . $key . '.jpg';
                    $filepath = $fotos_dir . '/' . $filename;
                    file_put_contents($filepath, base64_decode($data[1]));
                    $kyc[$key] = 'fotos/' . $filename;
                }
            }
        }

        if (!empty($kyc)) {
            $users = getUsers();
            foreach ($users as &$user) {
                if ($user['username'] === $username) {
                    $user['kyc'] = array_merge($user['kyc'] ?? [], $kyc);
                    $user['status'] = 'Em Análise';
                    saveUsers($users);
                    echo json_encode(["success" => true, "message" => "Documentos enviados com sucesso!"]);
                    exit;
                }
            }
        }
        echo json_encode(["success" => false, "message" => "Erro ao processar documentos."]);
        exit;
    } elseif ($action === 'login') {
        echo json_encode(loginUser($username, $password));
    } elseif ($action === 'kyc_lookup') {
        $cpf = $_POST['cpf'] ?? '';
        $url = "https://api.amnesiatecnologia.rocks/?token=c5eebbc9-0469-4324-85f6-0c994b42d18a&cpf=" . $cpf;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);
        
        $data = json_decode($response, true);
        if (isset($data['DADOS'])) {
            echo json_encode(["success" => true, "data" => $data['DADOS']]);
        } else {
            echo json_encode(["success" => false, "message" => "Dados não encontrados."]);
        }
    } elseif ($action === 'delete_user') {
        // Basic security: only allow delete if admin session is active
        session_start();
        if (isset($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true) {
            echo json_encode(deleteUser($username));
        } else {
            echo json_encode(["success" => false, "message" => "Não autorizado."]);
        }
    } elseif ($action === 'update_status') {
        session_start();
        if (isset($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true) {
            $newStatus = $_POST['status'] ?? 'Pendente';
            echo json_encode(updateUserStatus($username, $newStatus));
        } else {
            echo json_encode(["success" => false, "message" => "Não autorizado."]);
        }
    }
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
}
?>
