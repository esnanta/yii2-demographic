<?php

namespace tests\backend\unit;

use Codeception\Test\Unit;
use common\base\BaseController;
use Yii;
use yii\web\Session;

class BaseControllerFlashTest extends Unit
{
    public function testSuccessUsesEncodedOneTimeLayoutAlert(): void
    {
        $previous = Yii::$app->get('session', false);
        $previousSession = $_SESSION ?? null;
        // Exercise Yii's flash implementation in isolated in-memory session state.
        $session = new class extends Session {
            public function open()
            {
                // Avoid opening a native PHP session in the unit runner.
            }
        };
        $_SESSION = [];
        Yii::$app->set('session', $session);
        try {
            $controller = new class('flash-test', Yii::$app) extends BaseController {
                public function notify(string $message): void
                {
                    $this->flashSuccess($message);
                }
            };
            $this->assertFalse($session->hasFlash('alert'));
            $controller->notify('Saved <script>alert("x")</script> & data.');
            $this->assertTrue($session->hasFlash('alert'));
            $this->assertSame([
                'body' => 'Saved &lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; data.',
                'options' => ['class' => 'alert-success'],
            ], $session->getFlash('alert', null, true));
            $this->assertFalse($session->hasFlash('alert'));
            $this->assertFalse($session->hasFlash('success'));
        } finally {
            Yii::$app->set('session', $previous);
            if ($previousSession === null) {
                unset($_SESSION);
            } else {
                $_SESSION = $previousSession;
            }
        }
    }
}
