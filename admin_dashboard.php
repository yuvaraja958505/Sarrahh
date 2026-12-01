<?php
include 'includes/header.php';
?>

    <div class="dashboard-container">
        <h1 class="dashboard-title">Purchase Management</h1>
        <p class="dashboard-subtitle">Manage your purchases and inventory</p>
        
        <div class="card-container">
            <a href="add_purchases.php" class="card">
                <i class="fas fa-cart-plus card-icon"></i>
                <span>Add Orders</span>
            </a>
             <a href="searchbynumber.php" class="card">
                <i class="fas fa-search card-icon"></i>
                <span>Search By Phone Number</span>
            </a>
            <a href="view_pending_purchases.php" class="card">
                <i class="fas fa-clock card-icon"></i>
                <span>View Pending Orders</span>
            </a>
            
             <a href="view_embroidery_orders.php" class="card">
                <i class="fas fa-store card-icon"></i>
                <span>View Embroidery Orders</span>
            </a>

            <a href="delivered_purchases.php" class="card">
                <i class="fas fa-check-circle card-icon"></i>
                <span>Delivered Orders</span>
            </a>


            <a href="billing.php" class="card">
                <i class="fas fa-eye card-icon"></i>
                <span>Billing</span>
            </a>
             <a href="orderSummary.php" class="card">
             <i class="fas fa-box-open card-icon"></i>
             <span>Orders Summary</span>
            </a>
            <a href="add_masters.php" class="card">
                <i class="fas fa-user-plus card-icon"></i>
                <span>Add Masters</span>
            </a>
            <a href="add_stores.php" class="card">
                <i class="fas fa-store card-icon"></i>
                <span>Add Stores</span>
            </a>

        </div>
    </div>


<style>
:root {
    --primary: #a259e6;
    --primary-hover: #ff5ec3;
    --dark: #2c3e50;
    --light: #f8f9fa;
    --white: #ffffff;
    --gray: #7f8c8d;
}

.main-container {
    padding: 30px;
    min-height: 100vh;
    background-color: #f4f4f4;
}

.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 30px;
    background-color: #fff;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
}

.dashboard-title {
    font-size: 2.5rem;
    color: var(--dark);
    margin-bottom: 0.5rem;
    font-weight: 700;
    text-align: center;
}

.dashboard-subtitle {
    font-size: 1.1rem;
    color: var(--gray);
    margin-bottom: 2.5rem;
    text-align: center;
    font-weight: 400;
}

.card-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 25px;
}

.card {
    background-color: var(--white);
    border-radius: 12px;
    padding: 40px 20px;
    text-align: center;
    font-size: 1.2rem;
    font-weight: 600;
    color: var(--primary);
    text-decoration: none;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
    border: 1px solid #eaeaea;
}

.card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0) 100%);
    z-index: -1;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    background: linear-gradient(90deg, var(--primary-hover) 0%, var(--primary) 100%);
    color: var(--white);
}

.card-icon {
    font-size: 2.5rem;
    margin-bottom: 15px;
    transition: all 0.3s ease;
    color: inherit;
}

.card:hover .card-icon {
    transform: scale(1.1);
    color: inherit;
}

@media (max-width: 768px) {
    .dashboard-container {
        padding: 20px;
    }
    
    .dashboard-title {
        font-size: 2rem;
    }
    
    .card {
        padding: 30px 15px;
        font-size: 1.1rem;
    }
    
    .card-icon {
        font-size: 2rem;
    }
}

@media (max-width: 480px) {
    .main-container {
        padding: 15px;
    }
    
    .card-container {
        grid-template-columns: 1fr;
    }
}
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">