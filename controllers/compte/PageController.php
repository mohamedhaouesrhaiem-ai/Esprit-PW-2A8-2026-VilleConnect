<?php
class PageController extends Controller
{
    public function terms()
    {
        $this->render('pages/terms', ['title' => 'Conditions d\'utilisation', 'currentPage' => ''], 'layout_auth');
    }

    public function privacy()
    {
        $this->render('pages/privacy', ['title' => 'Politique de confidentialité', 'currentPage' => ''], 'layout_auth');
    }
}
