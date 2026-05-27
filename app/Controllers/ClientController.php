<?php
require_once __DIR__ . '/../Repositories/ClientRepository.php';

class ClientController {
    private ClientRepository $clientRepo;

    public function __construct() {
        $this->clientRepo = new ClientRepository();
    }

    private function validatePasswordComplexity(string $password, string $confirmPassword) {
        if ($password !== $confirmPassword) {
            throw new Exception("Parolele introduse nu coincid.");
        }

        //Min 8 caractere, min 1 litera mare, min 1 cifra
        if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
            throw new Exception("Parola trebuie să aibă minim 8 caractere, cel puțin o majusculă și o cifră.");
        }
        return true;
    }

    public function registerClient() {
        $data = json_decode(file_get_contents("php://input"), true);
        
        $username = trim($data['username'] ?? '');
        $password = trim($data['password'] ?? '');
        $confirmPassword = trim($data['confirm_password'] ?? '');
        $questionId = filter_var($data['question_id'] ?? null, FILTER_VALIDATE_INT);
        $answer = trim($data['security_answer'] ?? '');

        if (empty($username) || empty($password) || empty($confirmPassword) || !$questionId || empty($answer)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Toate campurile sunt obligatorii."]);
            return;
        }

        try {
            //Verific parolele
            $this->validatePasswordComplexity($password, $confirmPassword);

            //Encodare
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $answerHash = password_hash(strtolower($answer), PASSWORD_DEFAULT);

            $this->clientRepo->register($username, $passwordHash, $questionId, $answerHash);
            echo json_encode(["status" => "success", "message" => "Contul de client a fost creat cu succes!"]);
        } catch (Exception $e) {
            http_response_code(409);
            $msg = strpos($e->getMessage(), 'UNIQUE') !== false ? "Acest username este deja folosit." : $e->getMessage();
            echo json_encode(["status" => "error", "message" => $msg]);
        }
    }

    public function resetPassword() {
        $data = json_decode(file_get_contents("php://input"), true);
        
        $username = trim($data['username'] ?? '');
        $questionId = filter_var($data['question_id'] ?? null, FILTER_VALIDATE_INT);
        $answer = trim($data['security_answer'] ?? '');
        $newPassword = trim($data['new_password'] ?? '');
        $confirmNewPassword = trim($data['confirm_new_password'] ?? '');

        if (empty($username) || !$questionId || empty($answer) || empty($newPassword) || empty($confirmNewPassword)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Te rog completeaza toate datele pentru resetare."]);
            return;
        }

        $client = $this->clientRepo->getClientByUsername($username);

        //Verific daca clientul exista si daca a selectat intrebarea corecta
        if (!$client || $client['security_question_id'] != $questionId) {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Date de securitate incorecte."]);
            return;
        }

        if (!password_verify(strtolower($answer), $client['security_answer_hash'])) {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Raspunsul la intrebarea de securitate este gresit."]);
            return;
        }

        try {
            $this->validatePasswordComplexity($newPassword, $confirmNewPassword);

            //Daca a trecut de aceste filtre, ii setez noua parola
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

            $this->clientRepo->updatePassword($client['id'], $newPasswordHash);
            echo json_encode(["status" => "success", "message" => "Parola a fost actualizata! Acum te poti loga cu noua parola."]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Eroare la actualizarea parolei."]);
        }
    }

    //Functie de Autentificare pentru clienti
    public function loginClient() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $data = json_decode(file_get_contents("php://input"), true);
        $username = trim($data['username'] ?? '');
        $password = trim($data['password'] ?? '');

        if (empty($username) || empty($password)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Te rog introdu username si parola."]);
            return;
        }

        $client = $this->clientRepo->getClientByUsername($username);

        if ($client && password_verify($password, $client['password_hash'])) {
            session_regenerate_id(true);
        
            $_SESSION['is_client'] = true;
            $_SESSION['client_id'] = $client['id'];
            $_SESSION['client_username'] = $client['username'];
            $_SESSION['client_csrf_token'] = bin2hex(random_bytes(32));

            echo json_encode([
                "status" => "success", 
                "message" => "Autentificare cu succes ca si client!",
                "csrf_token" => $_SESSION['client_csrf_token']
            ]);
        } else {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Username sau parola incorecta."]);
        }
    }

    public function logout() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        unset($_SESSION['is_client']);
        unset($_SESSION['is_client'], $_SESSION['client_id'], $_SESSION['client_username'], $_SESSION['client_csrf_token']);
        echo json_encode(["status" => "success", "message" => "Client deconectat."]);
    }

    public function whoami() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        echo json_encode([
            "status" => "success",
            "is_client" => $_SESSION['is_client'] ?? false,
            "client_username" => $_SESSION['client_username'] ?? null,
            "is_admin" => $_SESSION['is_admin'] ?? false
        ]);
    }
}
?>