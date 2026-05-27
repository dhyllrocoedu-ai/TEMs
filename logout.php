<?php
require_once __DIR__ . '/includes/auth.php';
logout();
session_start();
flash('success', 'You have been logged out successfully.');
redirect('/index.php');
