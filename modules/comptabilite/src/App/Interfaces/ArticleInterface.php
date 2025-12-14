<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface ArticleInterface
{
    public function getAllArticles(int $id = null);
    public function createArticle(array $data);
    public function updateArticle(array $data, int $id);
    public function getArticlesByCategory(int $categorieId);
    public function getArticlesByType(string $type);
    public function getActiveArticles();
    public function filterArticles(array $filters = []);
}

