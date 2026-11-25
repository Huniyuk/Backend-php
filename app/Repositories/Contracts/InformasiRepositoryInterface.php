<?php

    namespace App\Repositories\Contracts;


    interface InformasiRepositoryInterface {

        public function store(array $data);

        public function update($id,array $data);

        public function delete($id);

        public function index($id);

        public function viewAll();

    }










?>