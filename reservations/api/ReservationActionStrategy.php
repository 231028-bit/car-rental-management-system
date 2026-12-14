<?php
interface ReservationActionStrategy
{
    public function actions($row, $today);
}

class CustomerReservationStrategy implements ReservationActionStrategy
{
    public function actions($row, $today)
    {
        $active = $row['status'] == 'Pending' || $row['status'] == 'Confirmed';
        $canEdit = $active && $row['start_date'] > $today;
        return [
            'can_edit' => $canEdit,
            'can_cancel' => $canEdit,
            'can_confirm' => false,
            'can_complete' => false
        ];
    }
}

class StaffReservationStrategy implements ReservationActionStrategy
{
    public function actions($row, $today)
    {
        $pending = $row['status'] == 'Pending';
        $confirmed = $row['status'] == 'Confirmed';
        $canEdit = ($pending || $confirmed) && $row['start_date'] >= $today;
        return [
            'can_edit' => $canEdit,
            'can_cancel' => $canEdit || $pending,
            'can_confirm' => $pending && $row['start_date'] >= $today,
            'can_complete' => $confirmed && $row['start_date'] <= $today
        ];
    }
}

class ReservationActionContext
{
    private $strategy;

    public function __construct(ReservationActionStrategy $strategy)
    {
        $this->strategy = $strategy;
    }

    public function actions($row, $today)
    {
        return $this->strategy->actions($row, $today);
    }
}
