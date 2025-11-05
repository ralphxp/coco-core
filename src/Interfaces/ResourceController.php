<?php

namespace Codizium\CocoCore\Interfaces;

interface ResourceController
{
    public function index(): mixed;
    public function create(): mixed;
    public function store(): mixed;
    public function show(): mixed;
    public function update(): mixed;
    public function delete(): mixed;
}
