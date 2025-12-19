<?php

/** @var yii\web\View $this */

$this->title = 'Спортивный клуб API';
?>
<style>
    .site-index {
        min-height: calc(100vh - 200px);
        padding: 4rem 0;
        background: #fafbfc;
    }
    .api-card {
        background: white;
        border: 1px solid #e1e8ed;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        padding: 3.5rem;
        max-width: 750px;
        margin: 0 auto;
    }
    .api-title {
        color: #2c3e50;
        font-weight: 600;
        margin-bottom: 1rem;
        font-size: 2.2rem;
        letter-spacing: -0.5px;
    }
    .api-subtitle {
        color: #5a6c7d;
        font-size: 1.05rem;
        margin-bottom: 2.5rem;
        line-height: 1.7;
    }
    .info-section {
        background: #f8f9fa;
        border-left: 3px solid #6c757d;
        padding: 1.75rem;
        margin-top: 2rem;
    }
    .info-title {
        color: #495057;
        font-weight: 600;
        margin-bottom: 1rem;
        font-size: 1.15rem;
    }
    .info-text {
        color: #6c757d;
        line-height: 1.8;
        margin-bottom: 1rem;
    }
    .docs-list {
        list-style: none;
        padding: 0;
        margin: 1rem 0 0 0;
    }
    .docs-list li {
        padding: 0.6rem 0;
        color: #495057;
        padding-left: 1.8rem;
        position: relative;
        border-bottom: 1px solid #e9ecef;
    }
    .docs-list li:last-child {
        border-bottom: none;
    }
    .docs-list li:before {
        content: "→";
        position: absolute;
        left: 0;
        color: #adb5bd;
        font-weight: normal;
    }
</style>

<div class="site-index">
    <div class="container">
        <div class="api-card">
            <div class="mb-4">
                <h1 class="api-title">Спортивный клуб API</h1>
                <p class="api-subtitle">
                    Серверная платформа для управления услугами спортивного клуба:<br>
                    расписание тренировок, абонементы, клиенты, тренеры и бронирование занятий
                </p>
            </div>

            <div class="info-section">
                <h2 class="info-title">Документация</h2>
                <p class="info-text">
                    Подробная документация по использованию API доступна в следующих документах:
                </p>
                <ul class="docs-list">
                    <li>Техническое задание</li>
                    <li>Пояснительная записка</li>
                    <li>Руководство администратора</li>
                </ul>
            </div>
        </div>
    </div>
</div>
