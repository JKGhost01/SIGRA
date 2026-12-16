<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    use \App\Shared\Http\ApiResponses;

    final protected function dispatchEntity(string $entity, string $operation, array $args): mixed
    {
        require_once APPPATH.'Helpers/azyron_access_helper.php';
        $permission=$entity.'.'.$operation;
        if (!isset(azyronPermissions()[$permission])) {
            throw new \LogicException('Unknown operation');
        }
        $action=$args[0] ?? '';
        $id=$args[1] ?? null;
        $entry=APPPATH."Views/$entity/$operation/index.php";
        $run=function () use ($entry,$permission,$action,$id) {
            $result=require $entry;
            return is_string($result) ? $this->response->setBody($result) : $result;
        };
        return str_starts_with($action,'api-') ? $this->responderApi($run) : $run();
    }
}
