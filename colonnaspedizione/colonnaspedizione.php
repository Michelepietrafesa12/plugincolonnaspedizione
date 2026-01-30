<?php
/**
 * Colonna Spedizione - Adds a "Spedizione" column to the Orders list
 * showing the carrier selected by the customer.
 *
 * Compatible with PrestaShop 8.2+
 *
 * @author Michelepietrafesa12
 * @license MIT
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Grid\Column\Type\DataColumn;
use PrestaShop\PrestaShop\Core\Grid\Filter\Filter;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class ColonnaSpedizione extends Module
{
    public function __construct()
    {
        $this->name = 'colonnaspedizione';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Michelepietrafesa12';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '8.99.99'];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Colonna Spedizione');
        $this->description = $this->l('Aggiunge la colonna "Spedizione" nella lista ordini del back office con il corriere selezionato.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('actionOrderGridDefinitionModifier')
            && $this->registerHook('actionOrderGridQueryBuilderModifier');
    }

    public function uninstall()
    {
        return parent::uninstall();
    }

    /**
     * Hook to add the column definition to the orders grid.
     */
    public function hookActionOrderGridDefinitionModifier(array $params)
    {
        /** @var \PrestaShop\PrestaShop\Core\Grid\Definition\GridDefinitionInterface $definition */
        $definition = $params['definition'];

        $definition->getColumns()->addAfter(
            'payment',
            (new DataColumn('carrier_name'))
                ->setName($this->l('Spedizione'))
                ->setOptions([
                    'field' => 'carrier_name',
                ])
        );

        $definition->getFilters()->add(
            (new Filter('carrier_name', TextType::class))
                ->setAssociatedColumn('carrier_name')
                ->setTypeOptions([
                    'required' => false,
                    'attr' => [
                        'placeholder' => $this->l('Corriere'),
                    ],
                ])
        );
    }

    /**
     * Hook to modify the query builder and add the carrier data.
     */
    public function hookActionOrderGridQueryBuilderModifier(array $params)
    {
        /** @var \Doctrine\DBAL\Query\QueryBuilder $searchQueryBuilder */
        $searchQueryBuilder = $params['search_query_builder'];

        /** @var \PrestaShop\PrestaShop\Core\Search\Filters\OrderFilters $searchCriteria */
        $searchCriteria = $params['search_criteria'];

        $searchQueryBuilder->addSelect('car.`name` AS `carrier_name`');
        $searchQueryBuilder->leftJoin(
            'o',
            _DB_PREFIX_ . 'order_carrier',
            'oc',
            'o.`id_order` = oc.`id_order`'
        );
        $searchQueryBuilder->leftJoin(
            'oc',
            _DB_PREFIX_ . 'carrier',
            'car',
            'oc.`id_carrier` = car.`id_carrier`'
        );

        if ('carrier_name' === $searchCriteria->getOrderBy()) {
            $searchQueryBuilder->orderBy('car.`name`', $searchCriteria->getOrderWay());
        }

        foreach ($searchCriteria->getFilters() as $filterName => $filterValue) {
            if ('carrier_name' === $filterName) {
                $searchQueryBuilder->andWhere('car.`name` LIKE :carrier_name');
                $searchQueryBuilder->setParameter('carrier_name', '%' . $filterValue . '%');
            }
        }

        /** @var \Doctrine\DBAL\Query\QueryBuilder $countQueryBuilder */
        $countQueryBuilder = $params['count_query_builder'];

        $countQueryBuilder->leftJoin(
            'o',
            _DB_PREFIX_ . 'order_carrier',
            'oc',
            'o.`id_order` = oc.`id_order`'
        );
        $countQueryBuilder->leftJoin(
            'oc',
            _DB_PREFIX_ . 'carrier',
            'car',
            'oc.`id_carrier` = car.`id_carrier`'
        );

        foreach ($searchCriteria->getFilters() as $filterName => $filterValue) {
            if ('carrier_name' === $filterName) {
                $countQueryBuilder->andWhere('car.`name` LIKE :carrier_name');
                $countQueryBuilder->setParameter('carrier_name', '%' . $filterValue . '%');
            }
        }
    }
}
