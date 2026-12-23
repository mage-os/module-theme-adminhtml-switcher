<?php declare(strict_types=1);

namespace MageOS\ThemeAdminhtmlSwitcher\Plugin;

use LogicException;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\View\Design\Theme\FlyweightFactory;
use Magento\Theme\Model\View\Design;
use Psr\Log\LoggerInterface;

class ThemeAdminhtmlSwitcherPlugin
{
    protected const XML_PATH_ACTIVE_THEME = 'admin/system_admin_design/active_theme';

    protected ScopeConfigInterface $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param FlyweightFactory|null $themeFactory
     * @param ComponentRegistrarInterface|null $componentRegistrar
     * @param LoggerInterface|null $logger
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        private readonly ?FlyweightFactory $themeFactory = null,
        private readonly ?ComponentRegistrarInterface $componentRegistrar = null,
        private readonly ?LoggerInterface $logger = null
    ) {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @param Design $subject
     * @param mixed $themeId
     * @param string|null $area
     * @return array
     */
    public function beforeSetDesignTheme(Design $subject, mixed $themeId = null, ?string $area = null): array
    {
        if ($area !== null && $area !== Area::AREA_ADMINHTML) {
            return [$themeId, $area];
        }

        if ($subject->getArea() !== Area::AREA_ADMINHTML) {
            return [$themeId, $area];
        }

        $activeTheme = $this->scopeConfig->getValue(
            self::XML_PATH_ACTIVE_THEME,
            ScopeConfigInterface::SCOPE_TYPE_DEFAULT
        );

        if ($activeTheme === null) {
            return [$themeId, $area];
        }

        if ($this->isThemeAvailable($activeTheme)) {
            return [$activeTheme, $area];
        }

        $logger = $this->logger ?? ObjectManager::getInstance()->get(LoggerInterface::class);
        $logger->warning('Configured Admin theme is unavailable; using the incoming theme.', [
            'active_theme' => $activeTheme,
        ]);

        return [$themeId, $area];
    }

    /**
     * Check whether the configured theme is registered and loadable for Admin.
     *
     * @param mixed $activeTheme
     * @return bool
     */
    private function isThemeAvailable(mixed $activeTheme): bool
    {
        $themeFactory = $this->themeFactory ?? ObjectManager::getInstance()->get(FlyweightFactory::class);
        $registrar = $this->componentRegistrar
            ?? ObjectManager::getInstance()->get(ComponentRegistrarInterface::class);
        try {
            $theme = $themeFactory->create($activeTheme, Area::AREA_ADMINHTML);
            $fullPath = $theme->getFullPath();
            return $fullPath !== null
                && $theme->getArea() === Area::AREA_ADMINHTML
                && $registrar->getPath(ComponentRegistrar::THEME, $fullPath) !== null;
        } catch (LogicException) {
            return false;
        }
    }
}
