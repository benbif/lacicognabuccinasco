<?php
function fmt_date(?string $date): string {
  if (!$date) return '';
  $ts = strtotime($date);
  if ($ts === false) return htmlspecialchars($date);
  return date('d/m/Y', $ts);
}
function fmt_time(?string $time): string {
  if (!$time) return '';
  $ts = strtotime($time);
  if ($ts === false) return htmlspecialchars($time);
  return date('H:i', $ts);
}
function fmt_datetime(?string $dt): string {
  if (!$dt) return '';
  $ts = strtotime($dt);
  if ($ts === false) return htmlspecialchars($dt);
  return date('d/m/Y H:i', $ts);
}
