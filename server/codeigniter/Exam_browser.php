<?php
/**
 * CodeIgniter 3 controller bridge.
 *
 * Place this file at:
 *   maincbt/application/controllers/manager/Exam_browser.php
 *
 * It just delegates to the standalone PHP pages under server/manager/
 * exam-browser/. Routes are:
 *   /manager/exam-browser              -> settings
 *   /manager/exam-browser/pin          -> pin
 *   /manager/exam-browser/domains      -> domains
 *   /manager/exam-browser/logs         -> logs
 *
 * To register the menu entry in the manager sidebar, see
 * docs/DEPLOY.md (a one-line addition to the existing manager view).
 */
defined('BASEPATH') OR exit('No direct script access allowed');

class Exam_browser extends CI_Controller
{
    /** Absolute path to the standalone PHP files we ship in this repo. */
    private string $pagesDir;

    public function __construct()
    {
        parent::__construct();

        // Sessions/auth: lean on the existing CBT auth layer. Adjust if
        // your fork puts the login flag somewhere else.
        if (!$this->session->userdata('logged')) {
            redirect(base_url('index.php/auth'));
        }
        $level = strtolower((string) $this->session->userdata('level'));
        if (!in_array($level, ['manager', 'admin', 'guru'], true)) {
            show_error('Akses ditolak', 403);
        }

        // Pass the CI session into the legacy $_SESSION array so the
        // standalone manager pages "just work".
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['logged']   = true;
        $_SESSION['level']    = $level;
        $_SESSION['username'] = (string) $this->session->userdata('username');

        // The standalone pages live next to the CodeIgniter app.
        // Adjust if you move the server/ folder.
        $this->pagesDir = realpath(FCPATH . '../server/manager/exam-browser') ?: '';
        if ($this->pagesDir === '') {
            show_error('Exam Browser manager pages not deployed.', 500);
        }
    }

    private function render(string $file): void
    {
        $abs = $this->pagesDir . DIRECTORY_SEPARATOR . $file;
        if (!is_file($abs)) {
            show_404();
        }
        require $abs;
    }

    public function index():   void { $this->render('index.php');   }
    public function pin():     void { $this->render('pin.php');     }
    public function domains(): void { $this->render('domains.php'); }
    public function logs():    void { $this->render('logs.php');    }
}
