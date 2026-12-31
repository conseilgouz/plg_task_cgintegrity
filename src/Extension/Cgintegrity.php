<?php
/**
 * @component     Plugin Task CG Integrity
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL
 * @copyright (C) 2026 ConseilGouz. All Rights Reserved.
 * @author ConseilGouz
**/

namespace ConseilGouz\Plugin\Task\CGIntegrity\Extension;

defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Version;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status as TaskStatus;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use ConseilGouz\CGSecure\Helper\CGSecureHelper;

final class Cgintegrity extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;
    use TaskPluginTrait;

    /**
     * @var boolean
     * @since 4.1.0
     */
    protected $autoloadLanguage = true;
    /**
     * @var string[]
     *
     * @since 4.1.0
     */
    protected const TASKS_MAP = [
        'cgintegrity' => [
            'langConstPrefix' => 'PLG_TASK_CGINTEGRITY',
            'form'            => 'cgintegrity',
            'method'          => 'cgintegrity',
        ],
    ];
    protected $myparams;
    protected $pluginParams;
    /**
     * @inheritDoc
     *
     * @return string[]
     *
     * @since 4.1.0
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onTaskOptionsList'    => 'advertiseRoutines',
            'onExecuteTask'        => 'standardRoutineHandler',
            'onContentPrepareForm' => 'enhanceTaskItemForm',
        ];
    }

    protected function cgintegrity(ExecuteTaskEvent $event): int
    {
        $this->myparams = $event->getArgument('params');
        $this->goIntegrity();
        return TaskStatus::OK;
    }
    private function goIntegrity()
    {
        $lang = Factory::getApplication()->getLanguage();
        $lang->load('plg_task_cgintegrity');
        $cgsecure_params = CGSecureHelper::getParams();
        $this->checkJoomla();  // check Joomla version and get its json file
        $this->checkIntegrity();      // check Joomla integrity
        return TaskStatus::OK;
    }
    private function checkJoomla()
    {
        $j = new Version();
        $version = $j->getShortVersion();
        $file = JPATH_ROOT . '/media/plg_task_cgintegrity/json/J!'.$version.'.json';
        if (!is_file($file)) {
            if (!@copy('https://raw.githubusercontent.com/conseilgouz/plg_task_cgintegrity/main/media/json/J!'.$version.'.json', $file)) {
                $errors = error_get_last();
                return TaskStatus::OK;
            }
        }
    }

    private function checkIntegrity()
    {
    }
    private function delete($files = [])
    {
        foreach ($files as $file) {
            if (is_dir($file)) {
                Folder::delete($file);
            }

            if (is_file($file)) {
                File::delete($file);
            }
        }
    }

}
