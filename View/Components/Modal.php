<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Modal extends Component
{
    public $id = '';
    public $title = '';
    public $type = '';
    public $size = '';

    public function __construct($title, $type = '', $id = '', $size = '')
    {
        $this->id = $id;
        $this->title = $title;
        $this->type = $type;
        $this->size = $size;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render(): View
    {
        return view('components.modal');
    }

    public function getModelIdString(): string
    {
        if ($this->id != '') {
            return $this->id;
        }

        return "model" . rand(1111, 9999);
    }
}
