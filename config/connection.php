<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

class DBConnection
{
    private string $host = "localhost";
    private string $user = "root";
    private string $pass = "isNa270106";
    private string $db = "project_uas";
    private mysqli $conn;

    public function __construct()
    {
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->db);
        $this->conn->set_charset("utf8mb4");
    }

    public function get(): mysqli
    {
        return $this->conn;
    }
}
?>