<?php

class DashBoardController extends Controller
{
    public function index()
    {
        require_once __DIR__ . '/../services/SeasonService.php';
        global $pdo;

        date_default_timezone_set('America/Moncton');
        $xdate = $_POST['xdate'] ?? $_GET['date'] ?? date('Y-m-d');
        // ==============================
        // 1️⃣ DATE
        // ==============================
        

        $target = new DateTime($xdate);
        $day    = $target->format('l');
        $year   = (int)$target->format('Y');
        $month = (int)$target->format('m');
        $cycleYear = $year;

        // ==============================
        // 2️⃣ MENU
        // ==============================
        $cycle = MenuCycle::getSeasonAndWeek($xdate);
        $menuModel = new MenuModel($pdo);

        $menu = null;
        $id_unique = 0;

        $uniqueMenu = $menuModel->getUniqueMenuForDate($xdate);

        if ($uniqueMenu) {

            $menu     = $uniqueMenu;
            $saison   = $cycle['season'];
            $week     = null;
            $id_unique = $uniqueMenu['id'];

        } else {

            $saison = $cycle['season'];
            $week   = $cycle['week'];

            if ($week !== null) {
                $menu = $menuModel->getBaseMenu(
                    $saison,
                    $week,
                    $day,
                    $cycleYear
                );
            }
        }
        
        // ==============================
        // 3️⃣ INFO
        // ==============================
        $info = "📅 <strong>" . $target->format('l, d F Y') . "</strong> — 
                 Saison : <strong>$saison</strong> — 
                 Semaine : <strong>" . ($week ? "Week $week" : "Unique") . "</strong> — 
                 Jour : <strong>$day</strong> — 
                 Cycle : <strong>$cycleYear</strong>";

        // ==============================
        // 4️⃣ RESTRICTIONS
        // ==============================
        $restrictions = [];
        //var_dump($menu);
       // exit();
        if ($menu) {
            $dashboardModel = new DashboardModel($pdo);
            $restrictions = $dashboardModel->getMenuRestrictions($menu);
        }
        //-----------------------------
        //residents avec anniversaire aujourd'hui
        //----------------------------- 
        $residentModel = new ResidentModel($pdo);
        $birthdays = $residentModel->findByBornDate($xdate);
        //-----------------------------
        //residents avec fete anniversaire aujourd'hui
        //-----------------------------
        $feteModel = new FeteModel($pdo);
        $fetes = $feteModel->feteByDate($xdate);
        //-----------------------------
        //gâteaux d'anniversaire pour aujourd'hui
        $cakeModel = new CakeModel($pdo);
        $cakes = $cakeModel->cakeOrderByDate($xdate);
        //-----------------------------
        //saison pour aujourd'hui
        $seasonService = new SeasonService();
        $currentPeriod = $seasonService->getNextSeasonByDate($xdate);
        //------------------------------
        //Anniversaiers inferieur a 7 la date
        $birthdayModel = new BirthdayModel($pdo);
        $upcomingBirthdays = $birthdayModel->getFirstWeekBirthday((int)$target->format('m'));
        $anniversaires = $birthdayModel->getByMonthAndYear($month, $year);
        $currentBirthdayDate = new DateTimeImmutable('now', new DateTimeZone('America/Halifax'));
        $currentBirthdayMonth = (int)$currentBirthdayDate->format('m');
        $currentBirthdayYear = (int)$currentBirthdayDate->format('Y');
        $currentMonthBirthdays = $birthdayModel->getByMonthAndYear($currentBirthdayMonth, $currentBirthdayYear);
        $untreatedBirthdays = [];
        foreach ($currentMonthBirthdays as $birthdayRow) {
            $requisitionDate = trim((string)($birthdayRow['date_fete'] ?? ''));
            if ($requisitionDate === '' || substr($requisitionDate, 0, 10) === '0000-00-00') {
                $untreatedBirthdays[(int)$birthdayRow['id']] = $birthdayRow;
            }
        }
        $untreatedBirthdays = array_values($untreatedBirthdays);
        //-----------------------------
        $userId = $_SESSION['user_id'];
        $model = new DashBoardModel($pdo); // ou ton model existant
        $settings = $model->getUserSettings($userId);
        // Resident
        $lastResidents = $residentModel->getLastResidentId();
        // ==============================
        // 5️⃣ VIEW
        // ==============================
        $newInventoryOrders = (new InventoryOrderModel($pdo))->unread();
        require __DIR__ . '/../views/dashBoard/index.php';
    }
    public function saveSettings()
    {
        global $pdo;
        $userId = $_SESSION['user_id'];
        $cols  = $_POST['cols'] ?? 3;
        $color = $_POST['color'] ?? '#A8D8EA';
        $dashboardModel = new DashboardModel($pdo);
        $dashboardModel->savesetting($userId, $cols, $color);
        echo json_encode(['success' => true]);
    }
}