<?php

require_once "database.php";

class LaundryOrder extends Database {
    
    public $order_id = ""; 
    public $customer_id = "";
    public $customer_name_snapshot = ""; // To store name permanently
    public $customer_phone_snapshot = ""; // To store phone permanently
    public $weight_lbs = 0.0; 
    public $service_type = "";
    public $special_instructions = ""; 
    public $defect_log = "";
    public $detergent = "Standard"; 
    public $softener = "Standard";
    public $starch_level = "None";
    public $status = "Pending"; // Tracking Status
    public $date_created = "";
    public $total_amount = 0.00; // Assuming this property exists for revenue methods

    /**
     * Creates a new order record in the database.
     * Includes uniqueness check loop for order_id and data snapshotting.
     */
    public function addOrder() {
        // --- 1. Unique ID Generation Loop (REVISED) ---
        $max_attempts = 10; // Increased attempts for safety
        $attempt = 0;
        $this->date_created = date("Y-m-d H:i:s");
        
        do {
            $id_prefix = "ORD-" . date("ymd") . "-";
            
            // Use random_int for a cryptographically secure, 5-digit random suffix
            // This is more robust than uniqid() for guaranteed uniqueness in loops.
            $random_suffix = str_pad(random_int(10000, 99999), 5, '0', STR_PAD_LEFT); 
            
            $this->order_id = $id_prefix . $random_suffix; // Full ID: ORD-YYMMDD-XXXXX

            $sql_check = "SELECT COUNT(order_id) FROM laundry_order WHERE order_id = :order_id";
            $query_check = $this->connect()->prepare($sql_check);
            $query_check->bindParam(":order_id", $this->order_id);
            
            // Execute uniqueness check with error handling
            if (!$query_check->execute()) {
                error_log("DB error during Order ID check: " . implode(":", $query_check->errorInfo()));
                return false;
            }
            
            $count = $query_check->fetchColumn();

            if ($count == 0) {
                break; // Unique ID found
            }
            
            $attempt++;
            if ($attempt >= $max_attempts) {
                error_log("FATAL: Failed to generate a unique Order ID after {$max_attempts} attempts. Last ID tried: {$this->order_id}");
                return false;
            }

        } while (true);
        // --- END: Unique ID Generation Loop ---
        
        // --- 2. Insert with Snapshot Columns ---
        $sql = "INSERT INTO laundry_order (
                    order_id, 
                    customer_id, 
                    customer_name_snapshot, 
                    customer_phone_snapshot,
                    weight_lbs, 
                    service_type, 
                    special_instructions, 
                    defect_log, 
                    detergent, 
                    softener, 
                    starch_level, 
                    status, 
                    date_created,
                    total_amount 
                ) 
                VALUES (
                    :order_id, 
                    :customer_id, 
                    :customer_name_snapshot, 
                    :customer_phone_snapshot,
                    :weight_lbs, 
                    :service_type, 
                    :special_instructions, 
                    :defect_log, 
                    :detergent, 
                    :softener, 
                    :starch_level, 
                    :status, 
                    :date_created,
                    :total_amount
                )";
        
        $query = $this->connect()->prepare($sql);

        // Bind all parameters
        $query->bindParam(":order_id", $this->order_id);
        $query->bindParam(":customer_id", $this->customer_id);
        
        // Bind Snapshot data
        $query->bindParam(":customer_name_snapshot", $this->customer_name_snapshot); 
        $query->bindParam(":customer_phone_snapshot", $this->customer_phone_snapshot);
        
        $query->bindParam(":weight_lbs", $this->weight_lbs);
        $query->bindParam(":service_type", $this->service_type);
        $query->bindParam(":special_instructions", $this->special_instructions);
        $query->bindParam(":defect_log", $this->defect_log);
        
        // Bind detailed parameters
        $query->bindParam(":detergent", $this->detergent);
        $query->bindParam(":softener", $this->softener);
        $query->bindParam(":starch_level", $this->starch_level);
        
        $query->bindParam(":status", $this->status);
        $query->bindParam(":date_created", $this->date_created);
        $query->bindParam(":total_amount", $this->total_amount);

        // Execute insert with error handling
        if (!$query->execute()) {
             error_log("Order insert failed for ID {$this->order_id}: " . implode(":", $query->errorInfo()));
             return false;
        }
        return true;
    }
    
    /*Updates an existing order record in the database.*/
    public function editOrder($order_id) {
        $sql = "UPDATE laundry_order SET 
                    weight_lbs = :weight_lbs, 
                    service_type = :service_type, 
                    special_instructions = :special_instructions, 
                    defect_log = :defect_log, 
                    detergent = :detergent, 
                    softener = :softener, 
                    starch_level = :starch_level, 
                    status = :status,
                    total_amount = :total_amount
                WHERE id = :id";
        
        $query = $this->connect()->prepare($sql);

        // Bind all properties from the class instance (set during POST processing)
        $query->bindParam(":weight_lbs", $this->weight_lbs);
        $query->bindParam(":service_type", $this->service_type);
        $query->bindParam(":special_instructions", $this->special_instructions);
        $query->bindParam(":defect_log", $this->defect_log);
        $query->bindParam(":detergent", $this->detergent);
        $query->bindParam(":softener", $this->softener);
        $query->bindParam(":starch_level", $this->starch_level);
        $query->bindParam(":status", $this->status);
        $query->bindParam(":total_amount", $this->total_amount); // Added total_amount to edit
        $query->bindParam(":id", $order_id);

        return $query->execute();
    }

    /*Deletes an order record from the database by its primary key ID.*/
    public function deleteOrder($order_id) {
        $sql = "DELETE FROM laundry_order WHERE id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":id", $order_id);

        return $query->execute();
    }

    /**
     * Fetches all orders for a specific customer (for Order History).
     */
    public function fetchOrderHistory($customer_id) {
        $sql = "SELECT * FROM laundry_order WHERE customer_id = :customer_id ORDER BY date_created DESC";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":customer_id", $customer_id);

        if ($query->execute()) {
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } else {
            return [];
        }
    }

    /**
     * Fetches a single order by its primary key ID, including customer data.
     * Uses LEFT JOIN and COALESCE to prioritize live data, then snapshot data if customer is deleted.
     */
    public function fetchOrder($order_id) {
        $sql = "SELECT 
                    lo.*, 
                    COALESCE(c.name, lo.customer_name_snapshot) AS customer_name, 
                    COALESCE(c.phone_number, lo.customer_phone_snapshot) AS phone_number
                FROM laundry_order lo
                LEFT JOIN customer c ON lo.customer_id = c.id
                WHERE lo.id = :id";
                
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":id", $order_id);
        
        if ($query->execute()) {
            return $query->fetch(PDO::FETCH_ASSOC); 
        } else {
            return null;
        }
    }

    
    /**
     * Fetches all orders.
     * Uses LEFT JOIN and COALESCE to prioritize live data, then snapshot data if customer is deleted.
     */
    public function viewAllOrders($search = "", $month = null, $year = null) {
        
        $sql = "SELECT 
                    lo.*, 
                    COALESCE(c.name, lo.customer_name_snapshot) AS customer_name, 
                    COALESCE(c.phone_number, lo.customer_phone_snapshot) AS phone_number 
                FROM laundry_order lo
                LEFT JOIN customer c ON lo.customer_id = c.id
                WHERE (lo.order_id LIKE CONCAT('%', :search, '%') 
                    OR lo.customer_name_snapshot LIKE CONCAT('%', :search, '%')
                    OR lo.customer_phone_snapshot LIKE CONCAT('%', :search, '%')
                    OR c.name LIKE CONCAT('%', :search, '%') 
                    OR c.phone_number LIKE CONCAT('%', :search, '%'))";
        
        // Array to hold WHERE clause bindings
        $bindings = [":search" => $search];

        // Add MONTH filter
        if ($month && is_numeric($month) && $month > 0 && $month <= 12) {
            $sql .= " AND MONTH(lo.date_created) = :month";
            $bindings[":month"] = $month;
        }

        // Add YEAR filter
        if ($year && is_numeric($year) && $year > 0) {
            $sql .= " AND YEAR(lo.date_created) = :year";
            $bindings[":year"] = $year;
        }

        // Final ordering
        $sql .= " ORDER BY lo.date_created DESC";

        $query = $this->connect()->prepare($sql);
        
        // Bind parameters dynamically
        foreach ($bindings as $key => &$value) {
            $query->bindParam($key, $value); 
        }
        
        if ($query->execute()) {
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } else {
            return [];
        }
    }

    /*Reports total count of orders grouped by service type (for Pie Chart).*/
    public function getServiceTypeAnalysis() {
        $sql = "SELECT service_type, COUNT(id) as total_orders 
                FROM laundry_order 
                GROUP BY service_type 
                ORDER BY total_orders DESC";

        $query = $this->connect()->prepare($sql);
        
        if ($query->execute()) {
            return $query->fetchAll(PDO::FETCH_ASSOC); // Fetch as associative array
        } else {
            return [];
        }
    }

    /**
     * Retrieves data for Order Volume Analysis reports (Daily/Monthly Bar Chart).
     */
    public function getOrderVolumeAnalysis($period_sql_fragment, $period_name) {
        $sql = "SELECT {$period_sql_fragment} as {$period_name}, COUNT(id) as total_orders 
                FROM laundry_order 
                GROUP BY {$period_name} 
                ORDER BY {$period_name} DESC";

        $query = $this->connect()->prepare($sql);
        
        if ($query->execute()) {
            return $query->fetchAll(PDO::FETCH_ASSOC); // Fetch as associative array for Chart.js
        } else {
            return [];
        }
    }

    public function getRevenueAnalysis($period_sql_fragment, $period_name) {
        $sql = "SELECT 
                    {$period_sql_fragment} as {$period_name}, 
                    SUM(total_amount) as total_revenue 
                FROM laundry_order 
                WHERE status = 'Completed' AND total_amount > 0
                GROUP BY {$period_name} 
                ORDER BY {$period_name} DESC";

        $query = $this->connect()->prepare($sql);
        
        if ($query->execute()) {
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } else {
            return [];
        }
    }

    public function getRevenueSummary() {
        $sql = "SELECT 
                    SUM(total_amount) as total_revenue, 
                    COUNT(id) as total_completed_orders 
                FROM laundry_order 
                WHERE status = 'Completed'";

        $query = $this->connect()->prepare($sql);
        
        if ($query->execute()) {
            // Fetch one row containing the aggregated data
            return $query->fetch(PDO::FETCH_ASSOC); 
        } else {
            return ['total_revenue' => 0.00, 'total_completed_orders' => 0];
        }
    }
}