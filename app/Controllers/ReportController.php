<?php
namespace App\Controllers;

use App\Config\AppConfig;
use App\Config\Database;
use App\Models\Category;
use App\Models\Location;
use PDO;

class ReportController {
    private $db;
    private $categoryModel;
    private $locationModel;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->categoryModel = new Category();
        $this->locationModel = new Location();
    }

    public function index() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        $type = $_GET['type'] ?? 'inventaris';
        $startDate = $_GET['start_date'] ?? '';
        $endDate = $_GET['end_date'] ?? '';
        $categoryId = $_GET['category_id'] ?? '';
        $locationId = $_GET['location_id'] ?? '';

        $reportData = $this->getReportData($type, $startDate, $endDate, $categoryId, $locationId);

        $categories = $this->categoryModel->getAll();
        $locations = $this->locationModel->getAll();

        $viewTitle = "Laporan & Statistik";
        require_once dirname(dirname(__DIR__)) . '/app/Views/reports/index.php';
    }

    public function export() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        $type = $_GET['type'] ?? 'inventaris';
        $format = $_GET['format'] ?? 'print'; // 'print' (PDF) or 'excel'
        $startDate = $_GET['start_date'] ?? '';
        $endDate = $_GET['end_date'] ?? '';
        $categoryId = $_GET['category_id'] ?? '';
        $locationId = $_GET['location_id'] ?? '';

        $reportData = $this->getReportData($type, $startDate, $endDate, $categoryId, $locationId);

        $typeName = ucfirst($type);
        if ($type === 'rusak') $typeName = "Barang Rusak";
        if ($type === 'hilang') $typeName = "Barang Hilang";

        if ($format === 'excel') {
            // Excel Export using HTML tables headers
            header("Content-Type: application/vnd.ms-excel; charset=utf-8");
            header("Content-Disposition: attachment; filename=Laporan_" . $typeName . "_" . date('Ymd') . ".xls");
            header("Pragma: no-cache");
            header("Expires: 0");

            require_once dirname(dirname(__DIR__)) . '/app/Views/reports/excel_template.php';
            exit();
        } else {
            // Print layout which triggers browser PDF print
            $viewTitle = "Cetak Laporan " . $typeName;
            require_once dirname(dirname(__DIR__)) . '/app/Views/reports/print_template.php';
            exit();
        }
    }

    private function getReportData($type, $startDate, $endDate, $categoryId, $locationId) {
        $data = [];
        $params = [];
        $where = [];

        switch ($type) {
            case 'inventaris':
                $sql = "SELECT i.*, c.category_name, l.location_name 
                        FROM items i 
                        JOIN categories c ON i.category_id = c.id 
                        JOIN locations l ON i.location_id = l.id 
                        WHERE i.is_active = 1";
                
                if (!empty($categoryId)) {
                    $sql .= " AND i.category_id = :category_id";
                    $params['category_id'] = $categoryId;
                }
                if (!empty($locationId)) {
                    $sql .= " AND i.location_id = :location_id";
                    $params['location_id'] = $locationId;
                }
                
                $sql .= " ORDER BY i.item_code ASC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                $data = $stmt->fetchAll();
                break;

            case 'peminjaman':
                $sql = "SELECT l.*, u.name as borrower_name, u.username as borrower_username, r.role_name as borrower_role
                        FROM loans l
                        JOIN users u ON l.user_id = u.id
                        JOIN roles r ON u.role_id = r.id";
                
                if (!empty($startDate)) {
                    $where[] = "l.loan_date >= :start_date";
                    $params['start_date'] = $startDate;
                }
                if (!empty($endDate)) {
                    $where[] = "l.loan_date <= :end_date";
                    $params['end_date'] = $endDate;
                }
                if (!empty($where)) {
                    $sql .= " WHERE " . implode(" AND ", $where);
                }
                
                $sql .= " ORDER BY l.loan_date DESC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                $loans = $stmt->fetchAll();

                // Hydrate items for each loan
                foreach ($loans as &$loan) {
                    $sqlItems = "SELECT li.quantity, i.item_code, i.item_name 
                                 FROM loan_items li 
                                 JOIN items i ON li.item_id = i.id 
                                 WHERE li.loan_id = :loan_id";
                    $stmtItems = $this->db->prepare($sqlItems);
                    $stmtItems->execute(['loan_id' => $loan['id']]);
                    $loan['items'] = $stmtItems->fetchAll();
                }
                $data = $loans;
                break;

            case 'pengembalian':
                $sql = "SELECT ret.*, l.loan_code, l.loan_date, u.name as borrower_name, p.name as officer_name 
                        FROM returns ret
                        JOIN loans l ON ret.loan_id = l.id
                        JOIN users u ON l.user_id = u.id
                        JOIN users p ON ret.processed_by = p.id";

                if (!empty($startDate)) {
                    $where[] = "DATE(ret.return_date) >= :start_date";
                    $params['start_date'] = $startDate;
                }
                if (!empty($endDate)) {
                    $where[] = "DATE(ret.return_date) <= :end_date";
                    $params['end_date'] = $endDate;
                }
                if (!empty($where)) {
                    $sql .= " WHERE " . implode(" AND ", $where);
                }

                $sql .= " ORDER BY ret.return_date DESC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                $returns = $stmt->fetchAll();

                // Hydrate return details
                foreach ($returns as &$ret) {
                    $sqlItems = "SELECT ri.quantity, ri.condition_status, ri.notes, i.item_code, i.item_name 
                                 FROM return_items ri 
                                 JOIN items i ON ri.item_id = i.id 
                                 WHERE ri.return_id = :return_id";
                    $stmtItems = $this->db->prepare($sqlItems);
                    $stmtItems->execute(['return_id' => $ret['id']]);
                    $ret['items'] = $stmtItems->fetchAll();
                }
                $data = $returns;
                break;

            case 'rusak':
                $sql = "SELECT i.*, c.category_name, l.location_name 
                        FROM items i 
                        JOIN categories c ON i.category_id = c.id 
                        JOIN locations l ON i.location_id = l.id 
                        WHERE i.is_active = 1 AND i.condition_status IN ('Rusak Ringan', 'Rusak Berat')";
                
                if (!empty($categoryId)) {
                    $sql .= " AND i.category_id = :category_id";
                    $params['category_id'] = $categoryId;
                }
                if (!empty($locationId)) {
                    $sql .= " AND i.location_id = :location_id";
                    $params['location_id'] = $locationId;
                }
                
                $sql .= " ORDER BY i.item_code ASC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                $data = $stmt->fetchAll();
                break;

            case 'hilang':
                $sql = "SELECT i.*, c.category_name, l.location_name 
                        FROM items i 
                        JOIN categories c ON i.category_id = c.id 
                        JOIN locations l ON i.location_id = l.id 
                        WHERE i.is_active = 1 AND i.condition_status = 'Hilang'";
                
                if (!empty($categoryId)) {
                    $sql .= " AND i.category_id = :category_id";
                    $params['category_id'] = $categoryId;
                }
                if (!empty($locationId)) {
                    $sql .= " AND i.location_id = :location_id";
                    $params['location_id'] = $locationId;
                }
                
                $sql .= " ORDER BY i.item_code ASC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                $data = $stmt->fetchAll();
                break;
        }

        return $data;
    }
}
