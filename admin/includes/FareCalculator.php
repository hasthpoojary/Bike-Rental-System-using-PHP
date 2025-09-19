<?php

class FareCalculator {
    private $base_hourly_rate;
    private $base_daily_rate;
    private $condition_multiplier;
    private $mileage_multiplier;
    private $peak_hour_multiplier;
    private $weekend_multiplier;
    
    public function __construct($hourly_rate, $daily_rate) {
        $this->base_hourly_rate = $hourly_rate;
        $this->base_daily_rate = $daily_rate;
        
        // Initialize multipliers
        $this->condition_multiplier = [
            'excellent' => 1.0,
            'good' => 0.9,
            'fair' => 0.8,
            'poor' => 0.7
        ];
        
        $this->mileage_multiplier = [
            'low' => 1.0,      // 0-1000 km
            'medium' => 0.95,  // 1001-3000 km
            'high' => 0.9      // 3001+ km
        ];
        
        $this->peak_hour_multiplier = 1.2;  // 20% increase during peak hours
        $this->weekend_multiplier = 1.3;    // 30% increase on weekends
    }
    
    public function calculateFare($start_time, $end_time, $condition, $mileage) {
        $duration = $this->calculateDuration($start_time, $end_time);
        $is_weekend = $this->isWeekend($start_time);
        $is_peak_hour = $this->isPeakHour($start_time);
        
        // Get base rate based on duration
        $base_rate = $this->getBaseRate($duration);
        
        // Apply condition multiplier
        $condition_rate = $base_rate * $this->condition_multiplier[$condition];
        
        // Apply mileage multiplier
        $mileage_category = $this->getMileageCategory($mileage);
        $mileage_rate = $condition_rate * $this->mileage_multiplier[$mileage_category];
        
        // Apply time-based multipliers
        $final_rate = $mileage_rate;
        if ($is_weekend) {
            $final_rate *= $this->weekend_multiplier;
        }
        if ($is_peak_hour) {
            $final_rate *= $this->peak_hour_multiplier;
        }
        
        return [
            'total_amount' => round($final_rate, 2),
            'base_rate' => $base_rate,
            'condition_discount' => $base_rate - $condition_rate,
            'mileage_discount' => $condition_rate - $mileage_rate,
            'weekend_surcharge' => $is_weekend ? ($mileage_rate * ($this->weekend_multiplier - 1)) : 0,
            'peak_hour_surcharge' => $is_peak_hour ? ($mileage_rate * ($this->peak_hour_multiplier - 1)) : 0,
            'duration' => $duration,
            'is_weekend' => $is_weekend,
            'is_peak_hour' => $is_peak_hour
        ];
    }
    
    private function calculateDuration($start_time, $end_time) {
        $start = new DateTime($start_time);
        $end = new DateTime($end_time);
        $interval = $start->diff($end);
        
        $hours = $interval->h + ($interval->days * 24);
        return $hours;
    }
    
    private function getBaseRate($duration) {
        if ($duration >= 24) {
            $days = ceil($duration / 24);
            return $this->base_daily_rate * $days;
        } else {
            return $this->base_hourly_rate * $duration;
        }
    }
    
    private function isWeekend($datetime) {
        $date = new DateTime($datetime);
        $day = $date->format('N'); // 1 (Monday) to 7 (Sunday)
        return $day >= 6; // Saturday or Sunday
    }
    
    private function isPeakHour($datetime) {
        $date = new DateTime($datetime);
        $hour = (int)$date->format('G');
        return ($hour >= 8 && $hour <= 10) || ($hour >= 16 && $hour <= 18);
    }
    
    private function getMileageCategory($mileage) {
        if ($mileage <= 1000) {
            return 'low';
        } elseif ($mileage <= 3000) {
            return 'medium';
        } else {
            return 'high';
        }
    }
} 