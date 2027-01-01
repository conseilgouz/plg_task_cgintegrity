<?php
/**
 * @component     Plugin Task CG Integrity
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL
 * @copyright (C) 2026 ConseilGouz. All Rights Reserved.
 * @author ConseilGouz
**/

namespace ConseilGouz\Plugin\Task\CGIntegrity\Extension;

defined('_JEXEC') or die;
define('MEMORY_LIMIT', '256M');
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailTemplate;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\CMS\Version;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status as TaskStatus;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\SubscriberInterface;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;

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
        $return = $this->goIntegrity();
        return $return;
    }
    private function goIntegrity()
    {
        $lang = Factory::getApplication()->getLanguage();
        $lang->load('plg_task_cgintegrity');
        self::createLog();
        if (!$this->checkJoomla()) {
            return TaskStatus::KNOCKOUT;
        }  // check Joomla version and get its json file
        $this->checkExtensions();
        $this->clearCache();
        // Allocate the maximum allowed memory to the script (-1 = no limit)
        @ini_set('memory_limit', MEMORY_LIMIT);
        @ini_set('max_execution_time', '0');
        // Remove time limit; avoid 504 HTTP errors
        @ini_set('set_time_limit', '0');

        $this->checkIntegrity();      // check Joomla integrity
        return TaskStatus::OK;
    }
    private function checkJoomla()
    {
        $j = new Version();
        $version = $j->getShortVersion();
        $file = JPATH_ROOT . '/media/plg_task_cgintegrity/json/J!'.$version.'.json';
        if (!is_file($file)) {
            if (!@copy('https://raw.githubusercontent.com/conseilgouz/hashes/main/Joomla/J!'.$version.'.json', $file)) {
                $errors = error_get_last();
                Log::add('Task : Erreur ----> CheckJoomla : '.$errors['message'], Log::ERROR, 'plg_task_cgintegrity');
                return false;
            }
        }
        return true;
    }
    private function checkExtensions()
    {
    }
    private function clearCache()
    {
        try {
            $cacheModel = Factory::getApplication()->bootComponent('com_cache')->getMVCFactory()->createModel('Cache', 'Administrator', ['ignore_request' => true]);
            $cache = $cacheModel->getCache() ?? null;
            if ($cache) {
                foreach ($cache->getAll() as $group) {
                    $cache->clean($group->group);
                }
            }
        } catch (\Throwable $e) {
        }

    }
    private function checkIntegrity()
    {
        $j = new Version();
        $version = $j->getShortVersion();
        $file = JPATH_ROOT . '/media/plg_task_cgintegrity/json/J!'.$version.'.json';
        $arrCMS = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $arrSkipFiles = [];
        $_directory = JPATH_ROOT;
        $dir   = new \RecursiveDirectoryIterator($_directory, \RecursiveDirectoryIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($dir, \RecursiveIteratorIterator::LEAVES_ONLY);
        $notfound = 0;
        $files_arr = iterator_to_array($files);
        foreach ($files_arr as $key => $one) {
            // Don't process these files
            $file = $one->getPathname();
            if (in_array($file, $arrSkipFiles)) {
                unset($files_arr[$key]);
                continue;
            }
            try {
                // Only files and only when size is greater than zero
                // (A virus can't be an empty file)
                if (is_file($file) && (filesize($file) !== 0)) {
                    $md5 = md5_file($file);
                    if (isset($arrCMS[$md5])) {
                        unset($files_arr[$key]);
                        unset($arrCMS[$md5]);
                        continue;
                    }
                }
                $notfound++;
            } catch (\Exception $e) {

            }
        }
        $remain = count($files_arr);
        $remain_joomla = count($arrCMS);
        $report = '';
        if ($remain_joomla) {
            $ignored = ['/images/banners/banner.jpg','/images/banners/osmbanner1.png',
                        '/images/banners/osmbanner2.png','/images/banners/shop-ad-books.jpg',
                        '/images/banners/shop-ad.jpg','/images/banners/white.png',
                        '/images/headers/blue-flower.jpg','/images/headers/maple.jpg',
                        '/images/headers/raindrops.jpg','/images/headers/walden-pond.jpg',
                        '/images/headers/windows.jpg','/images/joomla_black.png',
                        '/images/powered_by.png',
                        '/images/sampledata/cassiopeia/nasa1-1200.jpg','/images/sampledata/cassiopeia/nasa1-400.jpg','/images/sampledata/cassiopeia/nasa1-640.jpg',
                        '/images/sampledata/cassiopeia/nasa2-1200.jpg','/images/sampledata/cassiopeia/nasa2-400.jpg','/images/sampledata/cassiopeia/nasa2-640.jpg',
                        '/images/sampledata/cassiopeia/nasa3-1200.jpg','/images/sampledata/cassiopeia/nasa3-400.jpg','/images/sampledata/cassiopeia/nasa3-640.jpg',
                        '/images/sampledata/cassiopeia/nasa4-1200.jpg','/images/sampledata/cassiopeia/nasa4-400.jpg',
                        '/images/sampledata/cassiopeia/nasa5-400.jpg',
                        '/README.txt','/robots.txt.dist','/web.config.txt'
                        ];
            foreach ($arrCMS as $key => $one) {
                if (in_array($one, $ignored)) {
                    unset($arrCMS[$key]);
                    continue;
                }
                if (!$report) {
                    $report = Text::sprintf('PLG_TASK_CGINTEGRITY_REPORT_CMS', $version);
                }
                $report .= $one.'<br>';
            }
        }
        if ($report) {
            $this->sendReport('title', $report);
        }
        return $notfound;
    }
    //
    // send report email to admin with sendEmail = 1
    //
    private function sendReport($title, $cr)
    {

        $app = Factory::getApplication();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->createQuery();
        $query->select('*')
            ->from('#__users ')
            ->where($db->quoteName('block') . ' = 0')
            ->where($db->quoteName('sendEmail') . ' = 1');
        $db->setQuery($query);
        $users = $db->loadObjectList();

        $data = ['report' => $cr,
                 'sitename' =>  str_replace(['@', '|'], '', $app->get('sitename'))
                 ];

        foreach ($users as $user) {
            $receiver = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($user->id);
            $mailer = new MailTemplate('plg_task_cgintegrity.report', $receiver->getParam('language', $app->get('language')));
            $mailer->addTemplateData($data);
            $mailer->addRecipient($receiver->email, $receiver->name);
            try {
                $send = $mailer->Send();
            } catch (\Exception $e) {
                Log::add('Task : Erreur ----> report non envoyé à '.$receiver->email.'/'.$e->getMessage(), Log::ERROR, 'plg_task_cgintegrity');
                continue; // try next one
            }
        }
    }
    //
    // create log file
    //
    private function createLog()
    {
        Log::addLogger(
            array('text_file' => 'plg_task_cgintegrity.log.php'),
            Log::ALL,
            array('plg_task_cgintegrity')
        );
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
