<?php

namespace app\components;

use Yii;
use yii\base\Component;
use yii\web\UploadedFile;

class FileUploader extends Component
{
    public $basePath = '@webroot/uploads';
    public $baseUrl = '/uploads'; // Относительный URL для доступа к файлам

    /**
     * Загрузить файл в папку объекта
     * @param UploadedFile $file
     * @param string $folderType (users, trainers, abonements, halls)
     * @param int $objectId
     * @param string $fieldName (avatar, photo, main_photo)
     * @return string|null URL загруженного файла
     */
    public function uploadFile($file, $folderType, $objectId, $fieldName = 'file')
    {
        if (!$file || !$file instanceof UploadedFile) {
            return null;
        }

        // Проверка типа файла
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $fileType = $file->type;
        if (empty($fileType) && isset($_FILES[$fieldName]['type'])) {
            $fileType = $_FILES[$fieldName]['type'];
        }
        if (!$fileType || !in_array($fileType, $allowedTypes)) {
            throw new \Exception('Недопустимый тип файла. Разрешены только JPG, PNG, GIF. Получен: ' . ($fileType ?: 'неизвестный'));
        }

        // Проверка размера (макс 5MB)
        $fileSize = $file->size;
        if (empty($fileSize) && isset($_FILES[$fieldName]['size'])) {
            $fileSize = $_FILES[$fieldName]['size'];
        }
        if ($fileSize > 5 * 1024 * 1024) {
            throw new \Exception('Файл слишком большой. Максимальный размер: 5MB. Получен: ' . round($fileSize / 1024 / 1024, 2) . 'MB');
        }

        $basePath = Yii::getAlias($this->basePath);
        $folderPath = $basePath . '/' . $folderType . '/' . $objectId;
        
        // Создаем папку если не существует
        if (!file_exists($folderPath)) {
            if (!mkdir($folderPath, 0755, true)) {
                throw new \Exception('Не удалось создать папку: ' . $folderPath);
            }
        }

        // Генерируем уникальное имя файла
        $extension = $file->extension ?: pathinfo($file->name, PATHINFO_EXTENSION);
        if (empty($extension)) {
            // Определяем расширение по типу файла
            $mimeTypes = [
                'image/jpeg' => 'jpg',
                'image/jpg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif'
            ];
            $extension = $mimeTypes[$fileType] ?? 'jpg';
        }
        
        $fileName = $fieldName . '_' . time() . '_' . uniqid() . '.' . $extension;
        $filePath = $folderPath . '/' . $fileName;

        if (!$file->saveAs($filePath)) {
            throw new \Exception('Не удалось сохранить файл: ' . $filePath);
        }

        // Формируем URL относительно корня сайта
        $baseUrl = rtrim($this->baseUrl, '/');
        return $baseUrl . '/' . $folderType . '/' . $objectId . '/' . $fileName;
    }

    /**
     * Удалить файл по URL
     * @param string $fileUrl
     * @return bool
     */
    public function deleteFile($fileUrl)
    {
        if (empty($fileUrl)) {
            return false;
        }

        // Извлекаем путь из URL
        $baseUrl = rtrim($this->baseUrl, '/');
        $relativePath = str_replace($baseUrl, '', $fileUrl);
        $filePath = Yii::getAlias($this->basePath) . $relativePath;

        if (file_exists($filePath) && is_file($filePath)) {
            return unlink($filePath);
        }

        return false;
    }

    /**
     * Удалить папку объекта со всеми файлами
     * @param string $folderType
     * @param int $objectId
     * @return bool
     */
    public function deleteFolder($folderType, $objectId)
    {
        $basePath = Yii::getAlias($this->basePath);
        $folderPath = $basePath . '/' . $folderType . '/' . $objectId;

        if (file_exists($folderPath) && is_dir($folderPath)) {
            return $this->deleteDirectory($folderPath);
        }

        return false;
    }

    /**
     * Рекурсивное удаление директории
     * @param string $dir
     * @return bool
     */
    private function deleteDirectory($dir)
    {
        if (!file_exists($dir)) {
            return true;
        }

        if (!is_dir($dir)) {
            return unlink($dir);
        }

        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }

            if (!$this->deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }

        return rmdir($dir);
    }

    /**
     * Получить UploadedFile из запроса
     * @param string $fieldName
     * @return UploadedFile|null
     */
    public function getUploadedFile($fieldName)
    {
        // Проверяем наличие файла в $_FILES
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        
        // Пробуем получить через getInstanceByName
        $file = UploadedFile::getInstanceByName($fieldName);
        
        return $file;
    }
}

