<?php

namespace Mpdf;

class ServiceFactory
{

	/**
	 * @var \Mpdf\Container\ContainerInterface|null
	 */
	private $container;

	public function __construct($container = null)
	{
		$this->container = $container;
	}

	public function getServices(
		\Mpdf $mpdf,
		
		//LoggerInterface $logger,
		$logger,
		
		$config,
		$languageToFont,
		$scriptToLanguage,
		$fontDescriptor,
		$bmp,
		$directWrite,
		$wmf
	) {
		$sizeConverter = new \Mpdf\SizeConverter($mpdf->dpi, $mpdf->default_font_size, $mpdf, $logger);

		$colorModeConverter = new \Mpdf\Color\ColorModeConverter();
		$colorSpaceRestrictor = new \Mpdf\Color\ColorSpaceRestrictor(
			$mpdf,
			$colorModeConverter
		);
		$colorConverter = new \Mpdf\Color\ColorConverter($mpdf, $colorModeConverter, $colorSpaceRestrictor);

		$tableOfContents = new \Mpdf\TableOfContents($mpdf, $sizeConverter);

		$cacheBasePath = $config['tempDir'] . '/mpdf';

		$cache = new Cache($cacheBasePath, $config['cacheCleanupInterval']);
		$fontCache = new \Mpdf\Fonts\FontCache(new Cache($cacheBasePath . '/ttfontdata', $config['cacheCleanupInterval']));

		$fontFileFinder = new \Mpdf\Fonts\FontFileFinder($config['fontDir']);

		if ($this->container && $this->container->has('httpClient')) {
			$httpClient = $this->container->get('httpClient');
		} elseif (\function_exists('curl_init')) {
			$httpClient = new \Mpdf\Http\CurlHttpClient($mpdf, $logger);
		} else {
			$httpClient = new \Mpdf\Http\SocketHttpClient($logger);
		}

		$localContentLoader = $this->container && $this->container->has('localContentLoader')
			? $this->container->get('localContentLoader')
			: new \Mpdf\File\LocalContentLoader();

		$assetFetcher = new \Mpdf\AssetFetcher($mpdf, $localContentLoader, $httpClient, $logger);

		$cssManager = new \Mpdf\CssManager($mpdf, $cache, $sizeConverter, $colorConverter, $assetFetcher);

		$otl = new \Mpdf\Otl($mpdf, $fontCache);

		$protection = new \Mpdf\Pdf\Protection(new \Mpdf\Pdf\Protection\UniqidGenerator());

		$writer = new \Mpdf\Writer\BaseWriter($mpdf, $protection);

		$gradient = new \Mpdf\Gradient($mpdf, $sizeConverter, $colorConverter, $writer);

		$formWriter = new \Mpdf\Writer\FormWriter($mpdf, $writer);

		$form = new \Mpdf\Form($mpdf, $otl, $colorConverter, $writer, $formWriter);

		$hyphenator = new \Mpdf\Hyphenator($mpdf);

		$imageProcessor = new \Mpdf\Image\ImageProcessor(
			$mpdf,
			$otl,
			$cssManager,
			$sizeConverter,
			$colorConverter,
			$colorModeConverter,
			$cache,
			$languageToFont,
			$scriptToLanguage,
			$assetFetcher,
			$logger
		);

		$tag = new Tag(
			$mpdf,
			$cache,
			$cssManager,
			$form,
			$otl,
			$tableOfContents,
			$sizeConverter,
			$colorConverter,
			$imageProcessor,
			$languageToFont
		);

		$fontWriter = new \Mpdf\Writer\FontWriter($mpdf, $writer, $fontCache, $fontDescriptor);
		$metadataWriter = new \Mpdf\Writer\MetadataWriter($mpdf, $writer, $form, $protection, $logger);
		$imageWriter = new \Mpdf\Writer\ImageWriter($mpdf, $writer);
		$pageWriter = new \Mpdf\Writer\PageWriter($mpdf, $form, $writer, $metadataWriter);
		$bookmarkWriter = new \Mpdf\Writer\BookmarkWriter($mpdf, $writer);
		$optionalContentWriter = new \Mpdf\Writer\OptionalContentWriter($mpdf, $writer);
		$colorWriter = new \Mpdf\Writer\ColorWriter($mpdf, $writer);
		$backgroundWriter = new \Mpdf\Writer\BackgroundWriter($mpdf, $writer);
		$javaScriptWriter = new \Mpdf\Writer\JavaScriptWriter($mpdf, $writer);

		$resourceWriter = new \Mpdf\Writer\ResourceWriter(
			$mpdf,
			$writer,
			$colorWriter,
			$fontWriter,
			$imageWriter,
			$formWriter,
			$optionalContentWriter,
			$backgroundWriter,
			$bookmarkWriter,
			$metadataWriter,
			$javaScriptWriter,
			$logger
		);

		return [
			'otl' => $otl,
			'bmp' => $bmp,
			'cache' => $cache,
			'cssManager' => $cssManager,
			'directWrite' => $directWrite,
			'fontCache' => $fontCache,
			'fontFileFinder' => $fontFileFinder,
			'form' => $form,
			'gradient' => $gradient,
			'tableOfContents' => $tableOfContents,
			'tag' => $tag,
			'wmf' => $wmf,
			'sizeConverter' => $sizeConverter,
			'colorConverter' => $colorConverter,
			'hyphenator' => $hyphenator,
			'localContentLoader' => $localContentLoader,
			'httpClient' => $httpClient,
			'assetFetcher' => $assetFetcher,
			'imageProcessor' => $imageProcessor,
			'protection' => $protection,

			'languageToFont' => $languageToFont,
			'scriptToLanguage' => $scriptToLanguage,

			'writer' => $writer,
			'fontWriter' => $fontWriter,
			'metadataWriter' => $metadataWriter,
			'imageWriter' => $imageWriter,
			'formWriter' => $formWriter,
			'pageWriter' => $pageWriter,
			'bookmarkWriter' => $bookmarkWriter,
			'optionalContentWriter' => $optionalContentWriter,
			'colorWriter' => $colorWriter,
			'backgroundWriter' => $backgroundWriter,
			'javaScriptWriter' => $javaScriptWriter,
			'resourceWriter' => $resourceWriter
		];
	}

	public function getServiceIds()
	{
		return [
			'otl',
			'bmp',
			'cache',
			'cssManager',
			'directWrite',
			'fontCache',
			'fontFileFinder',
			'form',
			'gradient',
			'tableOfContents',
			'tag',
			'wmf',
			'sizeConverter',
			'colorConverter',
			'hyphenator',
			'localContentLoader',
			'httpClient',
			'assetFetcher',
			'imageProcessor',
			'protection',
			'languageToFont',
			'scriptToLanguage',
			'writer',
			'fontWriter',
			'metadataWriter',
			'imageWriter',
			'formWriter',
			'pageWriter',
			'bookmarkWriter',
			'optionalContentWriter',
			'colorWriter',
			'backgroundWriter',
			'javaScriptWriter',
			'resourceWriter',
		];
	}

}
