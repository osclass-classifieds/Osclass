<?php if(!defined('ABS_PATH') ) exit('ABS_PATH is not loaded. Direct access is not allowed.');

/*
 * Copyright 2014 Osclass
 * Copyright 2026 Osclass by OsclassPoint.com
 *
 * Osclass maintained & developed by OsclassPoint.com
 * You may not use this file except in compliance with the License.
 * You may download copy of Osclass at
 *
 *     https://osclass-classifieds.com/download
 *
 * Do not edit or add to this file if you wish to upgrade Osclass to newer
 * versions in the future. Software is distributed on an "AS IS" basis, without
 * warranties or conditions of any kind, either express or implied. Do not remove
 * this NOTICE section as it contains license information and copyrights.
 */


/**
 * Category DAO
 */
class Category extends DAO
{
  /**
   *
   * @var type
   */
  private static $instance;
  private $_language;
  private $_tree;
  private $_categories;
  private $_categoriesEnabled;
  private $_empty_tree;
  private $_relation;
  private $_emptyTree;
  private $_slugs;

  public static function newInstance($l = '') {
    if(!self::$instance instanceof self) {
      self::$instance = new self($l);
    }

    return self::$instance;
  }


  /**
   * Set data related to t_category table
   */
  function __construct($l = '') {
    parent::__construct();
    $this->setTableName('t_category');
    $this->setPrimaryKey('pk_i_id');
    $array_fields = array(
      'pk_i_id',
      'fk_i_parent_id',
      'i_expiration_days',
      'i_position',
      'b_enabled',
      's_icon',
      's_color',
      'b_price_enabled'
    );

    $this->setFields($array_fields);

    if($l == '') {
      $l = osc_current_user_locale();
    }

    $this->_language = $l;
    $this->_tree = null;
    $this->_relation = null;
    $this->_categories = null;
    $this->_emptyTree = true;
    $this->toTree();
  }

  /**
   * Function to search different types of conditions
   * Just enter your SQL conditions like "b.s_name != '' AND a.b_enabled = 1"
   * Note: param needs to be escaped, inside function will not be escaped
   *
   * @access public
   * @since unknown
   * @param mixed
   * @return array
   */
  public function listWhere() {
    $argv = func_get_args();
    $sql = null;

    switch(func_num_args()) {
      case 0:
        return array();
        break;

      case 1:
        $sql = $argv[0];
        break;

      default:
        $args = func_get_args();
        $format = array_shift($args);

        foreach($args as $k => $v) {
          $args[$k] = $this->dao->escape($v);
        }

        $sql = vsprintf($format, $args);
        break;
    }

    $key = md5(osc_base_url().'Category::listWhere'.(string)$this->_language.(string)$sql.'slug-');
    $found = null;
    $cache = osc_cache_get($key, $found);

    if(OC_ADMIN || $cache === false) {
      $this->dao->select("a.*, b.*, c.i_num_items");
      $this->dao->from($this->getTableName().' as a');
      $this->dao->join(
        DB_TABLE_PREFIX.'t_category_description as b',
        sprintf('(a.pk_i_id = b.fk_i_category_id AND b.fk_c_locale_code = "%s")', $this->dao->connId->real_escape_string($this->_language)),
        'INNER'
      );

      $this->dao->join(DB_TABLE_PREFIX.'t_category_stats  as c ', 'a.pk_i_id = c.fk_i_category_id', 'LEFT');

      if(defined('THEME_CATEGORY_TABLE') && THEME_CATEGORY_TABLE != '') {
        $this->dao->select('tct.*, 1 as theme_category_table_loaded');
        $this->dao->join(DB_TABLE_PREFIX . THEME_CATEGORY_TABLE . ' as tct ', 'a.pk_i_id = tct.fk_i_category_id', 'LEFT');
      }

      if($sql != null) {
        $this->dao->where($sql);
      }

      $this->dao->orderBy('i_position', 'ASC');
      $rs = $this->dao->get();

      // update 450
      if($rs === false) {
        $aux = array();
      } else if($rs->numRows() == 0) {
        $aux = array();
      } else {
        $aux = $rs->result();
      }

      // (missing translations #mariadb)
      // get all category IDs
      $this->dao->select("a.pk_i_id, a.i_position, b.*");
      $this->dao->from($this->getTableName().' as a');
      $this->dao->join(DB_TABLE_PREFIX.'t_category_description as b', 'a.pk_i_id = b.fk_i_category_id','INNER');

      if(defined('THEME_CATEGORY_TABLE') && THEME_CATEGORY_TABLE != '') {
        $this->dao->select('tct.*, 1 as theme_category_table_loaded');
        $this->dao->join(DB_TABLE_PREFIX . THEME_CATEGORY_TABLE . ' as tct ', 'a.pk_i_id = tct.fk_i_category_id', 'LEFT');
      }

      if($sql != null) {
        $this->dao->where($sql);
      }

      $this->dao->orderBy('i_position', 'ASC');
      $this->dao->groupBy('a.pk_i_id');
      $rs = $this->dao->get();

      $_categories = array();

      if($rs === false) {
        $_categories = array();
      } else {
        if($rs->numRows() == 0) {
          $_categories = array();
        } else {
          $_categories = $rs->result();
        }
      }
      // END - get all category IDs

      if(count($aux)<count($_categories)) {
        $finalArray = array();
        // $missing_categories = (int)count($_categories) - (int)count($aux);
        $mapIndexArray = array_column($aux, 'pk_i_id');

        foreach($_categories as $cat_key => $current) {
          $index = array_search($current['pk_i_id'], $mapIndexArray);

          if($index!==false) {
            $finalArray[$cat_key] = $aux[$index];

          } else { // current category doesn't exist in the current category array, (missing translation)
            $finalArray[$cat_key] = array();
            $this->dao->select("a.*, b.*, c.i_num_items");
            $this->dao->from($this->getTableName().' as a');
            $this->dao->join(DB_TABLE_PREFIX.'t_category_description as b', 'a.pk_i_id = b.fk_i_category_id','INNER');
            $this->dao->join(DB_TABLE_PREFIX.'t_category_stats  as c ', 'a.pk_i_id = c.fk_i_category_id', 'LEFT');

            if(defined('THEME_CATEGORY_TABLE') && THEME_CATEGORY_TABLE != '') {
              $this->dao->select('tct.*, 1 as theme_category_table_loaded');
              $this->dao->join(DB_TABLE_PREFIX . THEME_CATEGORY_TABLE . ' as tct ', 'a.pk_i_id = tct.fk_i_category_id', 'LEFT');
            }

            $this->dao->where('pk_i_id', (int)$current['pk_i_id']);
            $this->dao->where('s_name <> ""');
            $this->dao->limit(1);

            $rs = $this->dao->get();
            if($rs === false) {
              $_categoryInfo = array();
            } else {
              if($rs->numRows() == 0) {
                $_categoryInfo = array();
              } else {
                $category_element_array = $rs->row();
                $category_element_array['fk_c_locale_code'] = $this->_language;
                $_categoryInfo = $category_element_array;
              }
            }
            $finalArray[$cat_key] = $_categoryInfo;
          }
        }

        $aux = $finalArray;
      }

      foreach($aux as $k => $row) {
        if(isset($aux[$k]['s_slug'])) {
          $aux[$k]['s_slug'] = $this->urlCategorySlug($aux[$k]['s_slug']);
        }
      }

      osc_cache_set($key, $aux, OSC_CACHE_TTL);
      return $aux;

    } else {
      if(is_array($cache)) {
        foreach($cache as $k => $row) {
          if(isset($cache[$k]['s_slug'])) {
            $cache[$k]['s_slug'] = $this->urlCategorySlug($cache[$k]['s_slug']);
          }
        }
      }
      return $cache;
    }
  }

  /**
   * List all enabled categories
   *
   * @access public
   * @since unknown
   * @return array
   */
  public function listEnabled() {
    // $this->dao->where("b.s_name != ''");
    // $this->dao->where("a.b_enabled = 1");

    return $this->listWhere("b.s_name != '' AND a.b_enabled = 1");
  }


  /**
   * Get all the rows from the table t_city where user has listings
   *
   * @access public
   * @since unknown
   * @return array
   */
  public function listUser($user_id, $cache_enabled = true) {
    if($user_id <= 0) {
      return array();
    }

    return $this->listWhere(sprintf('a.b_enabled = 1 AND EXISTS (SELECT 1 FROM %st_item as ix WHERE a.pk_i_id = ix.fk_i_category_id AND ix.fk_i_user_id = %d)', DB_TABLE_PREFIX, (int)$user_id));
  }


  /**
   * Return categories in a tree
   *
   * @access public
   * @since unknown
   * @param bool $empty
   * @return array
   */
  public function toTree($empty = true) {
    $key = md5(osc_base_url().'Category::categoryToTree'.(string)$this->_language.(string)$empty.'slug-');
    $found = null;
    $cache = osc_cache_get($key, $found);

    if($cache===false) {
      if($empty==$this->_emptyTree && $this->_tree!=null) {
        return $this->_tree;
      }

      $this->_empty_tree = $empty;

      // if listEnabled has been called before, don't redo the query
      if($this->_categoriesEnabled) {
        $categories = $this->_categoriesEnabled;
      } else {
        $this->_categoriesEnabled = $this->listEnabled();
        $categories = $this->_categoriesEnabled;
      }

      $this->_categories = array();
      $this->_relation = array();

      foreach($categories as $c) {
        if($empty || (!$empty && $c['i_num_items']>0)) {
          $this->_categories[$c['pk_i_id']] = $c;
          if($c['fk_i_parent_id']==null) {
            $this->_tree[] = $c;
            $this->_relation[0][] = $c['pk_i_id'];
          } else {
            $this->_relation[$c['fk_i_parent_id']][] = $c['pk_i_id'];
          }
        }
      }

      if(count($this->_relation) == 0 || !isset($this->_relation[0])) {
        return array();
      }

      $this->_tree = $this->sideTree($this->_relation[0], $this->_categories, $this->_relation);

      $cache = ($cache == false ? array() : $cache);
      $cache['tree'] = $this->_tree;
      $cache['empty_tree'] = $this->_emptyTree;
      $cache['relation'] = $this->_relation;
      $cache['categories'] = $this->_categories;
      $cache['categoriesEnabled'] = $this->_categoriesEnabled;
      osc_cache_set($key, $cache, OSC_CACHE_TTL);

      return $this->_tree;

    } else {
      $this->_tree = $cache['tree'];
      $this->_empty_tree = $cache['empty_tree'];
      $this->_relation = $cache['relation'];
      $this->_categories = $cache['categories'];
      $this->_categoriesEnabled = $cache['categoriesEnabled'];

      return $this->_tree;
    }
  }

  /**
   * Helps create the tree
   *
   * @access private
   * @since unknown
   * @param array $branch
   * @param array $categories
   * @param array $relation
   * @return array
   */
  private function sideTree($branch, $categories, $relation) {
    $tree = array();

    if(!empty($branch)) {
      foreach($branch as $b) {
        $aux = $categories[$b];

        if(isset($relation[$b]) && is_array($relation[$b])) {
          $aux['categories'] = $this->sideTree($relation[$b], $categories, $relation);
        } else {
          $aux['categories'] = array();
        }

        $tree[] = $aux;
      }
    }

    return $tree;
  }

  /**
   * Find root categories
   *
   * @access public
   * @since unknown
   * @return array
   */
  public function findRootCategories() {
    // juanramon: specific condition
    // $this->dao->where('a.fk_i_parent_id IS NULL');
    // end specific condition

    return $this->listWhere('a.fk_i_parent_id IS NULL');
  }

  /**
   * Find root enabled categories
   *
   * @access public
   * @since unknown
   * @return array
   */
  public function findRootCategoriesEnabled() {
    // juanramon: specific condition
    // $this->dao->where('a.fk_i_parent_id IS NULL');
    // $this->dao->where('a.b_enabled', '1');
    // end specific condition

    return $this->listWhere('a.fk_i_parent_id IS NULL AND a.b_enabled = 1');
  }

  /**
   * Returns tree of a given category as the root
   *
   * @access public
   * @since unknown
   * @param integer$category
   * @return array
   */
  public function toSubTree($category = null) {
    $this->toTree();

    if($category==null) {
      return array();

    } else {
      if(isset($this->_relation[$category])) {
        $tree = $this->sideTree($this->_relation[$category], $this->_categories, $this->_relation);
        return $tree;

      } else {
        array();
      }
    }
  }

  /**
   * List all categories
   *
   * @access public
   * @since unknown
   * @return array
   */
  public function listAll($description = true) {
    return $this->listWhere('1 = 1');
  }

  /**
   * Return a tree of ALL (enabled & disabled) categories
   *
   * @access public
   * @since unknown
   * @return array
   */
  public function toTreeAll() {
    $categories = $this->listAll();
    $all_categories = array();
    $all_relation = array();
    $tree = array();

    foreach($categories as $c) {
      $all_categories[$c['pk_i_id']] = $c;
      if($c['fk_i_parent_id']==null) {
        $tree[] = $c;
        $all_relation[0][] = $c['pk_i_id'];
      } else {
        $all_relation[$c['fk_i_parent_id']][] = $c['pk_i_id'];
      }
    }

    if(isset($all_relation[0])) {
      $tree = $this->sideTree($all_relation[0], $all_categories, $all_relation);
    } else {
      $tree = array();
    }

    return $tree;
  }

  /**
   * Given a category, return the branch from the root to the category
   *
   * @access public
   * @since unknown
   * @param integer$category
   * @return array
   */
  public function toRootTree($cat = null, $locale = '') {
    $tree = array();

    if($locale == '') {
      $locale = $this->_language;
    }

    if($cat!=null) {
      $tree_b = array();
      if(is_numeric($cat)) {
        $cat = $this->findByPrimaryKey($cat, $locale);
      } else {
        $cat = $this->findBySlug($cat);
      }

      $tree[0] = $cat;

      while(isset($cat['fk_i_parent_id']) && $cat['fk_i_parent_id']!=null && $cat['fk_i_parent_id'] > 0) {
        $cat = $this->findByPrimaryKey($cat['fk_i_parent_id'], $locale);
        array_unshift($tree, '');//$cat);
        $tree[0] = $cat;
      }
    }

    return $tree;
  }

  /**
   * Return the root category of a one given
   *
   * @access public
   * @since unknown
   * @param integer $categoryID
   * @return array
   */
  public function findRootCategory($categoryID) {
    // juanramon: specific condition
    // $this->dao->where('a.fk_i_parent_id IS NOT NULL');
    // $this->dao->where('a.pk_i_id', $categoryID);
    // end specific condition

    $results = $this->listWhere('a.fk_i_parent_id IS NOT NULL AND a.pk_i_id = %d', (int)$categoryID);

    if(count($results) > 0) {
      return $this->findRootCategory($results[0]['fk_i_parent_id']);
    }

    return $this->findByPrimaryKey($categoryID);
  }

  /**
   * Find a category find its slug
   *
   * @access public
   * @since unknown
   * @param string $slug
   * @return array
   */
  public function findBySlug($slug) {
    $slug = trim((string)$slug);

    if($slug!='') {
      if(isset($this->_slugs[$slug])) {
        return $this->findByPrimaryKey($this->_slugs[$slug]);
      }

      // Arabic characters cannot be urlencoded, it will fail!
      $slug = $this->dao->connId->real_escape_string($slug);
      $slug = urlencode(urldecode($slug));

      $results = $this->listWhere('b.s_slug = %s', $slug);

      if(!is_array($results) || count($results) == 0) {
        $raw_slug = urldecode($slug);
        $alt_slug = '';
        if(preg_match('/^(.+)_([0-9]{1,3})$/', $raw_slug, $m)) {
          $alt_slug = $m[1] . '-' . $m[2];
        } else if(preg_match('/^(.+)-([0-9]{1,3})$/', $raw_slug, $m)) {
          $alt_slug = $m[1] . '_' . $m[2];
        }
        if($alt_slug != '' && $alt_slug != $raw_slug) {
          $alt_slug = $this->dao->connId->real_escape_string($alt_slug);
          $alt_slug = urlencode(urldecode($alt_slug));
          $results = $this->listWhere('b.s_slug = %s', $alt_slug);
        }
      }

      if(is_array($results) && count($results) > 0) {
        $this->_slugs[$slug] = $results[0]['pk_i_id'];
        return $results[0];
      }
    }

    return array();
  }

  /**
   * Same as toRootTree but reverse the results
   *
   * @access public
   * @since unknown
   * @param integer$category_id
   * @return array
   */
  public function hierarchy($category_id, $locale = '') {
    return array_reverse($this->toRootTree($category_id, $locale));
  }

  /**
   * Check if it's a root category
   *
   * @access public
   * @since unknown
   * @param integer$category_id
   * @return boolean
   */
  public function isRoot($categoryID) {
    // juanramon: specific condition
    // $this->dao->where('fk_i_parent_id IS NULL');
    // $this->dao->where('pk_i_id', $categoryID);
    // end specific condition

    $results = $this->listWhere('a.fk_i_parent_id IS NULL AND a.pk_i_id = %d', (int)$categoryID);

    if(count($results) > 0) {
      return true;
    }

    return false;
  }

  /**
   * returns the children of a given category
   *
   * @access public
   * @since unknown
   * @param integer $categoryID
   * @return array
   */
  public function findSubcategories($categoryID) {
    // $this->dao->where('fk_i_parent_id', (int)($categoryID));
    return $this->listWhere('fk_i_parent_id = %d', (int)$categoryID);
  }

  /**
   * returns the children of a given category
   *
   * @access public
   * @since unknown
   * @param integer $categoryID
   * @return array
   */
  public function findSubcategoriesEnabled($categoryID) {
    // $this->dao->where('fk_i_parent_id', (int)($categoryID));
    // $this->dao->where('a.b_enabled', '1');
    return $this->listWhere('a.fk_i_parent_id = %s AND a.b_enabled = 1', (int)$categoryID);
  }

  /**
   * Return a category given an id
   * This overwrite findByPrimaryKey of DAO model because we store the
   * categories on an array for the tree and it's faster than a SQL query
   *
   * @access public
   * @since unknown
   * @param int $categoryID primary key
   * @return array
   */
  // Rewrite uniqueness suffix _N to -N for URL slugs
  private function urlCategorySlug($slug) {
    return preg_replace('/_([0-9]{1,3})$/', '-$1', (string)$slug);
  }

  // Apply localized name, description and slug on a category row
  private function applyCategoryLocale(&$category, $locale) {
    if($locale == '' || $locale == 'all' || !is_array($category)) {
      return;
    }

    if(isset($category['locale'][$locale]['s_name'])) {
      $category['s_name'] = $category['locale'][$locale]['s_name'];
      $category['s_description'] = (isset($category['locale'][$locale]['s_description']) ? $category['locale'][$locale]['s_description'] : '');
      if(isset($category['locale'][$locale]['s_slug'])) {
        $category['s_slug'] = $category['locale'][$locale]['s_slug'];
      }
    } else if(isset($category['locale']) && is_array($category['locale']) && count($category['locale']) > 0) {
      $first = current($category['locale']);
      if(is_array($first) && isset($first['s_name'])) {
        $category['s_name'] = $first['s_name'];
        $category['s_description'] = (isset($first['s_description']) ? $first['s_description'] : '');
        if(isset($first['s_slug'])) {
          $category['s_slug'] = $first['s_slug'];
        }
      }
    }

    if(isset($category['s_slug'])) {
      $category['s_slug'] = $this->urlCategorySlug($category['s_slug']);
    }
  }

  public function findByPrimaryKey($categoryID, $locale = "") {
    if($categoryID == null || $categoryID <= 0) {
      return false;
    }

    $loadAllLocales = ($locale === 'all');
    $applyLocale = $this->_language;
    if($locale != '' && !$loadAllLocales) {
      $applyLocale = $locale;
    } else if($locale == '') {
      $locale = $this->_language;
    }

    $key = md5(osc_base_url().'Category::findByPrimaryKey'.$categoryID.$locale.'slug-');
    $found = null;
    $cache = osc_cache_get($key, $found);

    if($cache===false) {
      $category = array();

      if(isset($this->_categories[$categoryID])) {
        $category = $this->_categories[$categoryID];

        if($loadAllLocales || !isset($category['locale'])) {
          // fall through to load all descriptions
        } else {
          if(!$loadAllLocales) {
            $this->applyCategoryLocale($category, $applyLocale);
          }
          osc_cache_set($key, $category, OSC_CACHE_TTL);
          return $category;
        }
      } else {
        // $this->dao->where('pk_i_id', $categoryID);
        $category = $this->listWhere('a.pk_i_id = %d', (int)$categoryID);

        if(!isset($category[0]) || !isset($category[0]['pk_i_id'])) {
          return false;
        }
        $category = $category[0];
      }

      $this->dao->select();
      $this->dao->from($this->getTablePrefix() . 't_category_description as d');
      $this->dao->where('d.fk_i_category_id', $category['pk_i_id']);
      $this->dao->orderBy('d.fk_c_locale_code');

      if(defined('THEME_CATEGORY_TABLE') && THEME_CATEGORY_TABLE != '') {
        $this->dao->select('tct.*, 1 as theme_category_table_loaded');
        $this->dao->join(DB_TABLE_PREFIX . THEME_CATEGORY_TABLE . ' as tct ', 'd.fk_i_category_id = tct.fk_i_category_id', 'LEFT');
      }

      $result = $this->dao->get();

      if($result == false) {
        return false;
      }

      $sub_rows = $result->result();
      $row = array();
      foreach($sub_rows as $sub_row) {
        if(is_array($sub_row) && count($sub_row) > 0) {
          foreach($sub_row as $key => $val) {
            $category[$key] = $val;
          }
        }

        if(isset($sub_row['fk_c_locale_code'])) {
          $row[$sub_row['fk_c_locale_code']] = $sub_row;
        }
      }
      $category['locale'] = $row;

      if(array_key_exists($categoryID, $this->_categories)) {
        $store = $category;
        if(!$loadAllLocales) {
          $this->applyCategoryLocale($store, $this->_language);
        }
        $this->_categories[$categoryID] = $store;
      }

      if(!$loadAllLocales) {
        $this->applyCategoryLocale($category, $applyLocale);
      }
      osc_cache_set($key, $category, OSC_CACHE_TTL);
      return $category;
    } else {
      return $cache;
    }
  }

  /**
   * Return a category's name given an id
   *
   * @access public
   * @since 3.1
   * @param int $categoryID primary key
   * @return string
   */
  public function findNameByPrimaryKey($categoryID) {
    if($categoryID == null) {
      return false;
    }

    $category = array();

    if(array_key_exists($categoryID, $this->_categories)) {
      $category = $this->_categories[$categoryID];
    } else {
      $this->dao->select("s_name");
      $this->dao->from($this->getTablePrefix() . 't_category_description');
      $this->dao->where('fk_i_category_id', $categoryID);
      $this->dao->where('fk_c_locale_code', $this->_language);
      $result = $this->dao->get();

      if($result == false) {
        return false;
      }

      $category = $result->row();
    }

    if(isset($category['s_name'])) {
      return $category['s_name'];
    } else {
      return __('Non-Existent Category');
    }
  }

  /**
   * Return list of categories' name and id by locale
   *
   * @access public
   * @since 3.2.1
   * @param string $locale
   * @return array
   */
  public function _findNameIDByLocale($locale = null) {
    if($locale == null) {
      return false;
    }

    $this->dao->select("s_name, fk_i_category_id as pk_i_id");
    $this->dao->from($this->getTablePrefix() . 't_category_description');
    $this->dao->where('fk_c_locale_code', $locale);
    $result = $this->dao->get();

    if($result == false) {
      return array();
    }

    return $result->result();
  }

  /**
   * delete a category and all information linked to it
   *
   * @access public
   * @since unknown
   * @param integer$pk primary key
   */
  public function deleteByPrimaryKey($pk) {
    $items = Item::newInstance()->findByCategoryID((int)($pk));
    $subcats = $this->findSubcategories((int)($pk));
    if(count($subcats) > 0) {
      foreach($subcats as $s) {
        $this->deleteByPrimaryKey((int)($s["pk_i_id"]));
      }
    }

    if(count($items) > 0) {
      foreach($items as $item) {
        Item::newInstance()->deleteByPrimaryKey($item["pk_i_id"]);
      }
    }

    osc_run_hook('delete_category', (int)($pk));

    $this->dao->delete(sprintf('%st_plugin_category', DB_TABLE_PREFIX), array('fk_i_category_id' => (int)($pk)));
    $this->dao->delete(sprintf('%st_category_description', DB_TABLE_PREFIX), array('fk_i_category_id' => (int)($pk)));
    $this->dao->delete(sprintf('%st_category_stats', DB_TABLE_PREFIX), array('fk_i_category_id' => (int)($pk)));
    $this->dao->delete(sprintf('%st_meta_categories', DB_TABLE_PREFIX), array('fk_i_category_id' => (int)($pk)));
    return $this->dao->delete(sprintf('%st_category', DB_TABLE_PREFIX), array('pk_i_id' => (int)($pk)));
  }

  /**
   * Update a category
   *
   * @access public
   * @since unknown
   * @param array $fields
   * @param array $aFieldsDescriptions
   * @param int $pk primary key
   * @return mixed bool if there is an error, affectedRows if there isn't errors
   */
  public function updateByPrimaryKey($data, $pk) {

    $fields = $data['fields'];

    $aFieldsDescription = $data['aFieldsDescription'];
    $return = true;
    $affectedRows = 0;
    //UPDATE for category
    $res = $this->dao->update($this->getTableName(), $fields, array('pk_i_id' => $pk));
    if($res >= 0) {
      // update dt_expiration (tablel t_item) using category.i_expiration_days
      if($fields['i_expiration_days'] > 0) {
        $update_dt_expiration = sprintf('update %st_item as a
          left join %st_category  as b on b.pk_i_id = a.fk_i_category_id
          set a.dt_expiration = date_add(a.dt_pub_date, INTERVAL b.i_expiration_days DAY)
          where a.fk_i_category_id = %d ', DB_TABLE_PREFIX, DB_TABLE_PREFIX, $pk);

        $this->dao->query($update_dt_expiration);
      // update dt_expiration (table t_item) using the max date value
      } else if($fields['i_expiration_days'] == 0) {
        $update_dt_expiration = sprintf("update %st_item as a set a.dt_expiration = '9999-12-31 23:59:59' where a.fk_i_category_id = %d", DB_TABLE_PREFIX, $pk);
        $this->dao->query($update_dt_expiration);
      }

      $affectedRows = $res;

      foreach($aFieldsDescription as $k => $fieldsDescription) {
        //UPDATE for description of categories
        $fieldsDescription = array_intersect_key($fieldsDescription, array('s_name' => 1, 's_description' => 1, 's_slug' => 1));
        $fieldsDescription['fk_i_category_id'] = $pk;
        $fieldsDescription['fk_c_locale_code'] = $k;
        $slug_tmp = $slug = osc_sanitizeString(osc_apply_filter('slug', isset($fieldsDescription['s_name'])?$fieldsDescription['s_name']:''));
        $slug_unique = 1;

        while(true) {
          $cat_slug = $this->findBySlug($slug);
          if(!isset($cat_slug['pk_i_id']) || $cat_slug['pk_i_id']==$pk) {
            break;
          } else {
            $slug = $slug_tmp . '-' . $slug_unique;
            $slug_unique++;
          }
        }

        $fieldsDescription['s_slug'] = $slug;
        $array_where = array(
          'fk_i_category_id' => $pk,
          'fk_c_locale_code' => $fieldsDescription["fk_c_locale_code"]
        );

        $rs = $this->dao->update(DB_TABLE_PREFIX.'t_category_description', $fieldsDescription, $array_where);

        if($rs == 0) {
          $this->dao->select();
          $this->dao->from($this->tableName." as a");
          $this->dao->join(sprintf("%st_category_description as b", DB_TABLE_PREFIX), "a.pk_i_id = b.fk_i_category_id", "INNER");
          $this->dao->where("a.pk_i_id", $pk);
          $this->dao->where("b.fk_c_locale_code", $k);
          $result = $this->dao->get();
          $rows = $result->result();
          if($result->numRows == 0) {
            $res_insert = $this->insertDescription($fieldsDescription);
            $affectedRows += 1;
          }
        } else if($rs > 0) {
          $affectedRows += $rs;
        } else if(is_bool($rs)) { // catch error
          if($return) {
            $return = $rs;
          }
        }
      }
    } else {
      $return = $res;
    }

    if($return) {
      return $affectedRows;
    } else {
      return $return;
    }
  }

  /**
   * Inser a new category
   *
   * @access public
   * @since unknown
   * @param array $fields
   * @param array $aFieldsDescriptions
   */
  public function insert($fields, $aFieldsDescription = null) {
    $this->dao->insert($this->getTableName(),$fields);
    $category_id = $this->dao->insertedId();
    foreach($aFieldsDescription as $k => $fieldsDescription) {
      $fieldsDescription = array_intersect_key($fieldsDescription, array('s_name' => 1, 's_description' => 1, 's_slug' => 1));
      $fieldsDescription['fk_i_category_id'] = $category_id;
      $fieldsDescription['fk_c_locale_code'] = $k;
      $slug_tmp = $slug = osc_sanitizeString(osc_apply_filter('slug', $fieldsDescription['s_name']));
      $slug_unique = 1;
      while(true) {
        if(!$this->findBySlug($slug)) {
          break;
        } else {
          $slug = $slug_tmp . '-' . $slug_unique;
          $slug_unique++;
        }
      }
      $fieldsDescription['s_slug'] = $slug;
      $this->dao->insert(DB_TABLE_PREFIX . 't_category_description',$fieldsDescription);
    }

    return $category_id;
  }

  /**
   * Insert the description of a category
   *
   * @access public
   * @since unknown
   * @param array $fields_description
   * @return bool
   */
  public function insertDescription($fields_description) {
    if(!empty($fields_description['s_name'])) {
      return $this->dao->insert(DB_TABLE_PREFIX . 't_category_description', $fields_description);
    }
  }

  /**
   * Update categories' order
   *
   * @access public
   * @since unknown
   * @param integer $pk_i_id
   * @param integer $order
   * @return mixed false on fail, int of num. of affected rows
   */
  public function updateOrder($pk_i_id, $order) {
    return $this->dao->update($this->tableName, array('i_position' => $order), array('pk_i_id' => $pk_i_id));

  }

  /**
   * Update categories' expiration
   *
   * @access public
   * @since unknown
   * @param integer $pk_i_id
   * @param integer $expiration
   * @param boolean $updateSubcategories
   * @return mixed false on fail, int of num. of affected rows
   */
  public function updateExpiration($pk_i_id, $expiration, $updateSubcategories = false) {
    $itemManager = Item::newInstance();

    $this->dao->select('pk_i_id');
    $this->dao->from(DB_TABLE_PREFIX.'t_item');
    $this->dao->where(sprintf('fk_i_category_id = %d', $pk_i_id));
    $result = $this->dao->get();
    if($result == false) {
      $items = array();
    } else {
      $items = $result->result();
    }
    foreach($items as $item) {
      $itemManager->updateExpirationDate($item['pk_i_id'], $expiration);
    }
    $result = $this->dao->update($this->tableName, array('i_expiration_days' => $expiration), array('pk_i_id' => $pk_i_id));
    if($updateSubcategories) {
      $subcategories = $this->findSubcategories($pk_i_id);
      foreach($subcategories as $c) {
        $this->updateExpiration($c['pk_i_id'], $expiration, true);
      }
    }
    return $result;
  }

  /**
   * Update categories' price enabled
   *
   * @access public
   * @since unknown
   * @param integer $pk_i_id
   * @param integer $enabled
   * @param boolean $updateSubcategories
   * @return bool true on pass, false on fail
   */
  public function updatePriceEnabled($pk_i_id, $enabled, $updateSubcategories = false) {
    $result = $this->dao->update($this->tableName, array('b_price_enabled' => $enabled), array('pk_i_id' => $pk_i_id));
    if($updateSubcategories) {
      $subcategories = $this->findSubcategories($pk_i_id);
      foreach($subcategories as $c) {
        $this->updatePriceEnabled($c['pk_i_id'], $enabled, true);
      }
    }
    return $result;
  }

  /**
   * update name of a category
   *
   * @access public
   * @since unknown
   * @param integer $pk_i_id
   * @param string $locale
   * @param string $name
   * @return mixed false on fail, int of num. of affected rows
   */
  public function updateName($pk_i_id, $locale, $name) {
    return $this->dao->update(DB_TABLE_PREFIX.'t_category_description', array('s_name' => $name), array('fk_i_category_id' => $pk_i_id,'fk_c_locale_code' => $locale));
  }

  /**
   * Formats a value before being inserted in DB.
   */
  public function formatValue($value) {
    if(is_null($value)) return DB_CONST_NULL;
    else $value = trim((string)$value);
    switch($value) {
      case DB_FUNC_NOW:
      case DB_CONST_TRUE:
      case DB_CONST_FALSE:
      case DB_CONST_NULL:
        break;
      default:
        $value = '\'' . addslashes($value) . '\'';
        break;
    }

    return $value;
  }


  /**
   * Count all the rows from the table t_city
   *
   * @access public
   * @since unknown
   * @return array
   */
  public function count() {
    $key = md5(osc_base_url().'Category::count');
    $found = null;
    $cache = osc_cache_get($key, $found);

    if(OC_ADMIN || $cache === false) {
      $count = 0;

      $this->dao->select('count(*) as i_count');
      $this->dao->from($this->getTableName());
      $result = $this->dao->get();

      if($result !== false) {
        $data = $result->row();

        if(is_array($data) && isset($data['i_count'])) {
          $count = (int)$data['i_count'];
        }
      }

      osc_cache_set($key, $count, OSC_CACHE_TTL);
      return $count;
    }

    return $cache;
  }

  // Admin list: siblings under parent with search, sort and pagination
  public function adminListByParent($parentId, $start, $limit, $sortKey, $direction, $search) {
    $out = array('total' => 0, 'total_results' => 0, 'categories' => array());
    $start = (int)$start;
    $limit = (int)$limit;
    if($limit <= 0) {
      $limit = 25;
    }
    if($start < 0) {
      $start = 0;
    }

    $direction = strtoupper(trim((string)$direction));
    if($direction != 'ASC' && $direction != 'DESC') {
      $direction = 'ASC';
    }

    $sortMap = array(
      'name' => 'b.s_name',
      'children' => 'i_children_count',
      'items' => 'i_num_items',
      'expiration' => 'a.i_expiration_days',
      'price' => 'a.b_price_enabled',
      'icon' => 'a.s_icon',
      'color' => 'a.s_color',
      'order' => 'a.i_position',
      'position' => 'a.i_position',
      'status' => 'a.b_enabled',
    );

    if(!isset($sortMap[$sortKey])) {
      $sortKey = 'order';
    }
    $orderExpr = $sortMap[$sortKey];

    $parentId = (int)$parentId;
    $locale = $this->_language;
    $childrenSub = sprintf('(SELECT COUNT(*) FROM %st_category ch WHERE ch.fk_i_parent_id = a.pk_i_id)', DB_TABLE_PREFIX);

    $this->dao->select('COUNT(*) AS num');
    $this->dao->from($this->getTableName() . ' AS a');
    $this->adminApplyParentWhere($parentId);
    $rTot = $this->dao->get();
    if($rTot && $rTot->numRows() >= 1) {
      $rw = $rTot->row();
      $out['total'] = (int)$rw['num'];
    }

    $this->dao->select('COUNT(*) AS num');
    $this->dao->from($this->getTableName() . ' AS a');
    $this->dao->join(
      DB_TABLE_PREFIX . 't_category_description AS b',
      sprintf('a.pk_i_id = b.fk_i_category_id AND b.fk_c_locale_code = "%s"', $this->dao->connId->real_escape_string($locale)),
      'INNER'
    );
    $this->adminApplyParentWhere($parentId);
    $this->adminApplySearchWhere($search);
    $rF = $this->dao->get();
    if($rF && $rF->numRows() >= 1) {
      $rw = $rF->row();
      $out['total_results'] = (int)$rw['num'];
    }

    $this->dao->select('a.*, b.s_name, b.s_description, ' . $childrenSub . ' AS i_children_count, COALESCE(c.i_num_items, 0) AS i_num_items');
    $this->dao->from($this->getTableName() . ' AS a');
    $this->dao->join(
      DB_TABLE_PREFIX . 't_category_description AS b',
      sprintf('a.pk_i_id = b.fk_i_category_id AND b.fk_c_locale_code = "%s"', $this->dao->connId->real_escape_string($locale)),
      'INNER'
    );
    $this->dao->join(DB_TABLE_PREFIX . 't_category_stats AS c', 'a.pk_i_id = c.fk_i_category_id', 'LEFT');
    $this->adminApplyParentWhere($parentId);
    $this->adminApplySearchWhere($search);
    $this->dao->orderBy($orderExpr, $direction);
    if($sortKey == 'order' || $sortKey == 'position') {
      $this->dao->orderBy('a.pk_i_id', 'ASC');
    }
    $this->dao->limit($start, $limit);
    $rList = $this->dao->get();
    if($rList && $rList->numRows() >= 1) {
      $out['categories'] = $rList->result();
    }

    return $out;
  }

  // Restrict admin list to direct children of parent (roots when empty)
  private function adminApplyParentWhere($parentId) {
    if($parentId <= 0) {
      $this->dao->where('a.fk_i_parent_id IS NULL');
    } else {
      $this->dao->where('a.fk_i_parent_id', $parentId);
    }
  }

  // Quick search for admin category list
  private function adminApplySearchWhere($search) {
    $kw = trim((string)$search);
    if($kw === '') {
      return;
    }

    $like = '%' . str_replace(array('%', '_'), array('\\%', '\\_'), $kw) . '%';
    $conds = array();
    $conds[] = 'b.s_name LIKE "' . $this->dao->connId->real_escape_string($like) . '"';
    $conds[] = 'b.s_description LIKE "' . $this->dao->connId->real_escape_string($like) . '"';
    $conds[] = 'a.s_icon LIKE "' . $this->dao->connId->real_escape_string($like) . '"';
    $conds[] = 'a.s_color LIKE "' . $this->dao->connId->real_escape_string($like) . '"';

    if(ctype_digit($kw)) {
      $id = (int)$kw;
      $conds[] = 'a.pk_i_id = ' . $id;
      $conds[] = 'a.fk_i_parent_id = ' . $id;
    }

    $this->dao->where('(' . implode(' OR ', $conds) . ')');
  }

  // Count direct subcategories
  public function countSubcategories($categoryID) {
    $categoryID = (int)$categoryID;
    if($categoryID <= 0) {
      return 0;
    }

    $this->dao->select('COUNT(*) AS num');
    $this->dao->from($this->getTableName());
    $this->dao->where('fk_i_parent_id', $categoryID);
    $result = $this->dao->get();
    if($result) {
      $row = $result->row();
      if(is_array($row) && isset($row['num'])) {
        return (int)$row['num'];
      }
    }

    return 0;
  }

  // Depth from root (1 = root category)
  public function getCategoryDepth($categoryID) {
    $categoryID = (int)$categoryID;
    if($categoryID <= 0) {
      return 0;
    }

    return count($this->toRootTree($categoryID));
  }

  // Max depth of subtree including category (1 = leaf)
  public function getSubtreeMaxDepth($categoryID) {
    $categoryID = (int)$categoryID;
    if($categoryID <= 0) {
      return 0;
    }

    $subcats = $this->findSubcategories($categoryID);
    if(!is_array($subcats) || count($subcats) == 0) {
      return 1;
    }

    $max = 1;
    foreach($subcats as $sub) {
      $d = $this->getSubtreeMaxDepth((int)$sub['pk_i_id']);
      if($d > $max) {
        $max = $d;
      }
    }

    return $max + 1;
  }

  // All descendant category ids
  public function getDescendantIds($categoryID) {
    $categoryID = (int)$categoryID;
    $ids = array();
    if($categoryID <= 0) {
      return $ids;
    }

    $subcats = $this->findSubcategories($categoryID);
    if(is_array($subcats)) {
      foreach($subcats as $sub) {
        $sid = (int)$sub['pk_i_id'];
        $ids[] = $sid;
        $ids = array_merge($ids, $this->getDescendantIds($sid));
      }
    }

    return $ids;
  }

  // Validate parent change for admin edit
  public function canSetParent($categoryId, $newParentId) {
    $categoryId = (int)$categoryId;
    if($categoryId <= 0) {
      return false;
    }

    $maxLevels = (int)osc_num_category_levels();
    if($maxLevels <= 0) {
      $maxLevels = 4;
    }

    $subtreeHeight = $this->getSubtreeMaxDepth($categoryId);
    $newParentId = ($newParentId === '' || $newParentId === null ? 0 : (int)$newParentId);

    if($newParentId === $categoryId) {
      return false;
    }

    $descendants = $this->getDescendantIds($categoryId);
    if(in_array($newParentId, $descendants, true)) {
      return false;
    }

    if($newParentId <= 0) {
      return ($subtreeHeight <= $maxLevels);
    }

    $parentDepth = $this->getCategoryDepth($newParentId);
    if($parentDepth >= $maxLevels) {
      return false;
    }

    return (($parentDepth + $subtreeHeight) <= $maxLevels);
  }

  // Sibling rows for position controls
  public function listOrderRowsByParent($parentId) {
    $parentId = (int)$parentId;

    $this->dao->select('pk_i_id, i_position');
    $this->dao->from($this->getTableName());
    if($parentId <= 0) {
      $this->dao->where('fk_i_parent_id IS NULL');
    } else {
      $this->dao->where('fk_i_parent_id', $parentId);
    }
    $this->dao->orderBy('i_position', 'ASC');
    $this->dao->orderBy('pk_i_id', 'ASC');
    $result = $this->dao->get();

    if($result) {
      return $result->result();
    }

    return array();
  }

  // Persist sibling positions
  private function saveCategoryOrders($items) {
    if(!is_array($items) || count($items) == 0) {
      return 0;
    }

    require_once osc_lib_path() . 'osclass/classes/PositionOrder.php';

    $items = PositionOrder::normalize($items, 'pk_i_id', 'i_position', 1);
    $rows = 0;

    foreach($items as $item) {
      $rows += (int)$this->dao->update(
        $this->getTableName(),
        array('i_position' => (int)$item['i_position']),
        array('pk_i_id' => (int)$item['pk_i_id'])
      );
    }

    return $rows;
  }

  // Re-sequence sibling positions
  public function normalizeOrdersByParent($parentId) {
    $items = $this->listOrderRowsByParent($parentId);
    if(count($items) == 0) {
      return 0;
    }

    return $this->saveCategoryOrders($items);
  }

  // Move category position among siblings
  public function moveOrder($id, $direction) {
    $id = (int)$id;
    if($id <= 0 || ($direction !== 'up' && $direction !== 'down')) {
      return false;
    }

    $category = $this->findByPrimaryKey($id);
    if(empty($category) || !isset($category['pk_i_id'])) {
      return false;
    }

    $parentId = (isset($category['fk_i_parent_id']) && $category['fk_i_parent_id'] !== '' && $category['fk_i_parent_id'] !== null ? (int)$category['fk_i_parent_id'] : 0);

    require_once osc_lib_path() . 'osclass/classes/PositionOrder.php';

    $items = $this->listOrderRowsByParent($parentId);
    if(count($items) == 0) {
      return false;
    }

    $before = json_encode($items);
    $items = PositionOrder::move($items, $id, $direction, 'pk_i_id', 'i_position', 1);
    if($before === json_encode($items)) {
      return false;
    }

    $this->saveCategoryOrders($items);

    return true;
  }
}

/* file end: ./oc-includes/osclass/model/Category.php */
