<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\ContactForm;
use app\models\Diagnostico;
use app\models\Equipo;
use app\models\LoginForm;
use app\models\Mantenimiento;
use yii\captcha\CaptchaAction;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\base\Security;
use yii\mail\MailerInterface;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\Response;

class SiteController extends Controller
{
    public function __construct(
        $id,
        $module,
        private readonly MailerInterface $mailer,
        private readonly Security $security,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
            'captcha' => [
                'class' => CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
                'transparent' => true,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex(): string
    {
        $diagnosticosIniciales = Diagnostico::find()
            ->select(['equipo_id'])
            ->where(['tipo' => 'Diagnóstico inicial']);

        $contarEstadoConfirmado = static function (string $estado) use ($diagnosticosIniciales): int {
            $query = Equipo::find()
                ->alias('e')
                ->where([
                    'e.estado_registro' => 'Activo',
                    'e.estado_general' => $estado,
                ]);

            if ($estado !== 'Fuera de servicio') {
                $query->andWhere(['in', 'e.id', clone $diagnosticosIniciales]);
            }

            return (int) $query->count();
        };

        $equiposSinEstadoAsignado = (int) Equipo::find()
            ->alias('e')
            ->where(['e.estado_registro' => 'Activo'])
            ->andWhere([
                'or',
                ['<>', 'e.estado_general', 'Fuera de servicio'],
                ['e.estado_general' => null],
            ])
            ->andWhere(['not in', 'e.id', clone $diagnosticosIniciales])
            ->count();

        $estadosEquipo = [
            'Sin estado asignado' => $equiposSinEstadoAsignado,
            'Funcionando' => $contarEstadoConfirmado('Funcionando'),
            'En revisión' => $contarEstadoConfirmado('En revisión'),
            'En mantenimiento' => $contarEstadoConfirmado('En mantenimiento'),
            'Fuera de servicio' => $contarEstadoConfirmado('Fuera de servicio'),
        ];

        $totalEquiposActivos = (int) Equipo::find()
            ->where(['estado_registro' => 'Activo'])
            ->count();

        $equiposFueraDeServicio = (int) Equipo::find()
            ->where([
                'estado_registro' => 'Activo',
                'estado_general' => 'Fuera de servicio',
            ])
            ->count();

        $primerDiaDelMes = date('Y-m-01');
        $ultimoDiaDelMes = date('Y-m-t');
        $mantenimientosDelMes = (int) Mantenimiento::find()
            ->where(['between', 'fecha', $primerDiaDelMes, $ultimoDiaDelMes])
            ->count();

        $mantenimientosRecientes = Mantenimiento::find()
            ->with('equipo')
            ->orderBy(['fecha' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(5)
            ->all();

        $diagnosticosRecientes = Diagnostico::find()
            ->with('equipo')
            ->orderBy(['fecha' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(5)
            ->all();

        $equiposPorAtender = Equipo::find()
            ->where([
                'estado_registro' => 'Activo',
                'estado_general' => 'Fuera de servicio',
            ])
            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(5)
            ->all();

        return $this->render('index', [
            'estadosEquipo' => $estadosEquipo,
            'equiposSinEstadoAsignado' => $equiposSinEstadoAsignado,
            'totalEquiposActivos' => $totalEquiposActivos,
            'equiposFueraDeServicio' => $equiposFueraDeServicio,
            'mantenimientosDelMes' => $mantenimientosDelMes,
            'mantenimientosRecientes' => $mantenimientosRecientes,
            'diagnosticosRecientes' => $diagnosticosRecientes,
            'equiposPorAtender' => $equiposPorAtender,
        ]);
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm($this->security);

        if ($model->load($this->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return Response|string
     */
    public function actionContact(): Response|string
    {
        $model = new ContactForm();

        $contact = $model->load($this->request->post()) && $model->contact(
            $this->mailer,
            Yii::$app->params['adminEmail'],
            Yii::$app->params['senderEmail'],
            Yii::$app->params['senderName'],
        );

        if ($contact) {
            Yii::$app->session->setFlash(
                'success',
                'Thank you for contacting us. We will respond to you as soon as possible.',
            );

            return $this->refresh();
        }

        return $this->render('contact', ['model' => $model]);
    }

    /**
     * Displays about page.
     *
     * @return string
     */
    public function actionAbout(): string
    {
        return $this->render('about');
    }
}
