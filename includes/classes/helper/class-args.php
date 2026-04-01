<?php

class ARGS
{
    /**
     * Helper function to build query arguments
     * 
     * @param array $meta_query
     * @param string $filter_sortby
     * @param array $additional_args
     * @return array
     */
    private static function build_query_args($meta_query, $filter_sortby, $additional_args = [])
    {
        return array_merge(
            [
                'post_type'      => 'users',
                'posts_per_page' => -1,
                'orderby'        => 'display_name',
                'order'          => $filter_sortby,
                'meta_query'     => $meta_query
            ],
            $additional_args
        );
    }

    /**
     * Query users based on the supervisor ID
     * 
     * @param array $meta_query
     * @param string $filter_sortby
     * @param array|string $supervisor_ids
     * @return array
     */
    private static function query_users_by_supervisor($meta_query, $filter_sortby, $supervisor_ids)
    {
        if(!empty($supervisor_ids)){
            $meta_query[] = [
                'key'     => 'supervisor',
                'value'   => $supervisor_ids,
                'compare' => is_array($supervisor_ids) ? 'IN' : '=',
            ];
    
            $args = self::build_query_args($meta_query, $filter_sortby, []);
            $user_query = new WP_User_Query($args);
            
            return $user_query->results;
        }else{
            return [];
        }
        
    }

    /**
     * Build user arguments based on filters.
     *
     * @return array
     */
    public static function user_args($id, $roles)
    {
        // Get filters from query parameters
        $filter_area = isset($_GET['filter-area']) ? intval($_GET['filter-area']) : '';
        $filter_store = isset($_GET['filter-store']) ? intval($_GET['filter-store']) : '';
        $filter_position = isset($_GET['filter-position']) ? sanitize_text_field($_GET['filter-position']) : '';
        $filter_sortby = isset($_GET['filter-sortby']) && $_GET['filter-sortby'] !== '' ? sanitize_text_field($_GET['filter-sortby']) : 'ASC';

        // Initialize query arrays
        $meta_query = [];

        // Add meta query conditions based on the filters
        if ($filter_area) {
            $meta_query[] = [
                'key'     => 'area',
                'value'   => $filter_area,
                'compare' => '=',
            ];
        }

        if ($filter_store) {
            $meta_query[] = [
                'key'     => 'store',
                'value'   => $filter_store,
                'compare' => '=',
            ];
        }

        if ($filter_position) {
            $meta_query[] = [
                'key'     => 'employee_level',
                'value'   => $filter_position,
                'compare' => '=',
            ];
        }

		// Only exclude terminated users if not specifically filtering for terminated store
		if ($filter_store != 1497) {
			$meta_query[] = [
				'relation' => 'OR',
				[
					'key'     => 'terminated',
					'compare' => 'NOT EXISTS',
				],
				[
					'key'     => 'terminated',
					'value'   => '0',
					'compare' => '=',
				]
			];
		}
        
        // Case for area supervisor role
        if (!empty($roles) && in_array('area_supervisor', $roles)) {
            // Query users managed by the area supervisor
            $supervisor_users = self::query_users_by_supervisor([], $filter_sortby, $id);

            $manager_ids = [];
            $user_ids = [];
            $assistent_manager_user_ids = [];


            // Process the supervisor users
            foreach ($supervisor_users as $user) {
                if (in_array('manager', (array)$user->roles)) {
                    $manager_ids[] = $user->ID;
                } else {
                    $user_ids[] = $user->ID;
                }
            }
            
            // Process the manager users
            $manager_users = self::query_users_by_supervisor($meta_query, $filter_sortby, $manager_ids);
            foreach ($manager_users as $user) {
                if (in_array('assistant_manager', (array)$user->roles)) {
                    $assistent_manager_user_ids[] = $user->ID;
                } else {
                    $user_ids[] = $user->ID;
                }
            }
            // Process the assistent manager users
            $assistent_manager_users = self::query_users_by_supervisor($meta_query, $filter_sortby, $assistent_manager_user_ids);
            foreach ($assistent_manager_users as $user) {
                $user_ids[] = $user->ID;
            }
            // Combine all IDs
            $fetch_ids = array_merge($manager_ids, $user_ids, $assistent_manager_user_ids);
            if(!empty($fetch_ids)){
                return self::build_query_args($meta_query, $filter_sortby, [
                    'include' => $fetch_ids
                ]);
            }else{
                return [];
            }
           
        }
        // Case manager role
        if (!empty($roles) && in_array('manager', $roles) ) {
            $manager_users = self::query_users_by_supervisor([], $filter_sortby, $id);

            $assistant_manager_ids = [];
            $user_ids = [];
            $assistant_manager_user_ids = [];

            // Process the supervisor users
            foreach ($manager_users as $user) {
                if (in_array('assistant_manager', (array)$user->roles)) {
                    $assistant_manager_ids[] = $user->ID;
                }
            }

            // Query users managed by managers
            $assistant_manager_users = self::query_users_by_supervisor($meta_query, $filter_sortby, $assistant_manager_ids);
            foreach ($assistant_manager_users as $user) {
                $assistant_manager_user_ids[] = $user->ID;
            }

            // Combine all IDs
            $fetch_ids = array_merge($assistant_manager_ids, $user_ids, $assistant_manager_user_ids);

            if(!empty($fetch_ids)){
                return self::build_query_args($meta_query, $filter_sortby, [
                    'include' => $fetch_ids
                ]);
            }else{
                return [];
            }
            
        }
        // Case for assistant manager role
        if (!empty($roles) && in_array('assistant_manager', $roles)) {
            return self::build_query_args($meta_query, $filter_sortby, [
                'meta_query' => array_merge($meta_query, [
                    [
                        'key'     => 'supervisor',
                        'value'   => $id,
                        'compare' => '=',
                    ]
                ])
            ]);
        }

        // Default case: return users excluding administrators
        return self::build_query_args($meta_query, $filter_sortby, [
            'role__not_in' => ['Administrator']
        ]);
    }

    /**
     * Build evaluation arguments based on filters.
     *
     * @return array
     */
    public static function ev_args($id, $roles, $pro = "")
    {
        // am called assistant manager
        if ((!empty($roles) && array_intersect(['subscriber', 'employee' , 'assistant_manager'], $roles) ) || (!empty($roles) && array_intersect(['assistant_manager'], $roles) && !empty($pro) && $pro==="am" ) || (!empty($roles) && array_intersect(['manager'], $roles) && !empty($pro) && $pro==="manager" )) {
            if(array_intersect(['assistant_manager'], $roles))
            {
                return[
                    'post_type'      => 'evaluation',
                    'post_status'    => 'publish',
                    'posts_per_page' => -1,
                    'meta_query'     => [
                        'relation' => 'AND',
                        [
                            'key'     => 'associated_employee_id',
                            'value'   => $id,
                            'compare' => '='
                        ],
                        [
                            'key'     => 'edited_evalution',
                            'compare' => 'EXISTS'  
                        ]
                    ],
                    'meta_key' => 'skills_score',
                    'order'      => 'DESC',    
                ];

            }
            else
            {
                return [
                    'post_type' => 'evaluation',
                    'posts_per_page' => -1,
                    'meta_key' => 'skills_score',
                    'order'          => 'DESC',
                    'meta_query'     => [
                        [
                            'key'     => 'associated_employee_id',
                            'value'   => $id,
                            'compare' => '=',
                        ],
                    ],
                ];
            }

           

        }elseif (!empty($roles) && !empty($pro) && $pro==="pro") {
            if(in_array('manager', $roles)){
                $manager_users = self::query_users_by_supervisor([], 'ASC', $id);
                $assistant_manager_ids = [];
                // Process the supervisor users
                foreach ($manager_users as $user) {
                    if (in_array('assistant_manager', (array)$user->roles)) {
                        $assistant_manager_ids[] = $user->ID;
                    }
                }
                array_push($assistant_manager_ids, $id);
                return self::get_evaluation_by_manager($assistant_manager_ids,"multiple");
                
            }elseif(in_array('assistant_manager', $roles)){
                return self::get_evaluation_by_manager($id);
            }elseif(in_array('area_supervisor', $roles)){
                $supervisor_users = self::query_users_by_supervisor([], 'ASC', $id);
                $manager_users = [];
                $assistant_manager_ids = [];
                $employe = []; 
                // Process the supervisor users
                foreach ($supervisor_users as $user) {
                    if (in_array('manager', (array)$user->roles)) {
                        $manager_users[] = $user->ID;
                    }
                }
                // Process the manager users
                $user_under_manager = self::query_users_by_supervisor([], 'ASC', $manager_users);
                foreach ($user_under_manager as $user) {
                    if (in_array('assistant_manager', (array)$user->roles)) {
                        $assistant_manager_ids[] = $user->ID;
                    }
                }
                // Process the assistant manager users
                $user_under_assistant_manager = self::query_users_by_supervisor([], 'ASC', $assistant_manager_ids);
                foreach ($user_under_assistant_manager as $user) {
                    $employe[] = $user->ID;
                }
                $fetch_all_ids = array_merge($manager_users, $assistant_manager_ids, $employe);
                array_push($fetch_all_ids, $id);

                return self::get_evaluation_by_manager($fetch_all_ids,"multiple");
            }
        } 
        elseif (!empty($roles) && in_array('area_supervisor', $roles) && empty($pro)) {
            $supervisor_users = self::query_users_by_supervisor([], 'ASC', $id);
            $manager_users = [];
            $assistant_manager_ids = [];
            $employe = []; 
            // Process the supervisor users
            foreach ($supervisor_users as $user) {
                if (in_array('manager', (array)$user->roles)) {
                    $manager_users[] = $user->ID;
                }
            }
            // Process the manager users
            $user_under_manager = self::query_users_by_supervisor([], 'ASC', $manager_users);
            foreach ($user_under_manager as $user) {
                if (in_array('assistant_manager', (array)$user->roles)) {
                    $assistant_manager_ids[] = $user->ID;
                }
            }
            // Process the assistant manager users
            $user_under_assistant_manager = self::query_users_by_supervisor([], 'ASC', $assistant_manager_ids);
            foreach ($user_under_assistant_manager as $user) {
                $employe[] = $user->ID;
            }
            $fetch_all_ids = array_merge($manager_users, $assistant_manager_ids, $employe);
            array_push($fetch_all_ids, $id);

            return self::get_evaluation_by_manager($fetch_all_ids,"multiple");

            // return self::get_evaluation_by_supervisor($id);
        }elseif ( !empty($roles) && in_array('manager', $roles) && $pro === "pending"){
            $manager_users = self::query_users_by_supervisor([], 'ASC', $id);
            $assistant_manager_ids = [];
            // Process the supervisor users
            foreach ($manager_users as $user) {
                if (in_array('assistant_manager', (array)$user->roles)) {
                    $assistant_manager_ids[] = $user->ID;
                }
            }
            array_push($assistant_manager_ids, $id);
            return self::get_evaluation_by_manager($assistant_manager_ids,"multiple","pending");
            // return "test";
        } 
        elseif ((!empty($roles) && in_array('manager', $roles) && empty($pro)) || (!empty($roles) && in_array('assistant_manager', $roles) && empty($pro))) {
            if(in_array('manager', $roles)){
                $manager_users = self::query_users_by_supervisor([], 'ASC', $id);
                $assistant_manager_ids = [];
                // Process the supervisor users
                foreach ($manager_users as $user) {
                    if (in_array('assistant_manager', (array)$user->roles)) {
                        $assistant_manager_ids[] = $user->ID;
                    }
                }
                array_push($assistant_manager_ids, $id);
                return self::get_evaluation_by_manager($assistant_manager_ids,"multiple");
                
            }elseif(in_array('assistant_manager', $roles)){
                return self::get_evaluation_by_manager($id);
            }
            
        } else {
            return [
                'post_type' => 'evaluation',
                'posts_per_page' => -1,
                'meta_key' => 'skills_score',
                'order'          => 'DESC',
            ];
            // return "test a e";

        }
    }

    /**
     * Get evaluation by supervisor
     *
     * @return array
     */
    private static function get_evaluation_by_supervisor($id)
    {
        // Get users supervised by the given supervisor
        $supervisor_users = self::query_users_by_supervisor([], 'ASC', $id);

        $manager_ids = [];
        $user_ids = [];
        $supervisor_user_ids = [];

        // Process the supervisor users
        foreach ($supervisor_users as $user) {
            if (in_array('manager', (array)$user->roles)) {
                $manager_ids[] = $user->ID;
            } else {
                $user_ids[] = $user->ID;
            }
        }

        // Query users managed by managers
        $manager_users = self::query_users_by_supervisor([], 'ASC', $manager_ids);
        foreach ($manager_users as $user) {
            $supervisor_user_ids[] = $user->ID;
        }

        // Combine all IDs
        $fetch_ids = array_merge($manager_ids, $user_ids, $supervisor_user_ids);

        return [
            'post_type' => 'evaluation',
            'posts_per_page' => -1,
            'meta_key' => 'skills_score',
            'order'          => 'DESC',
            'include'        => $fetch_ids
        ];
    }

    /**
     * Get evaluation by manager
     *
     * @return array
     */
    private static function get_evaluation_by_manager($id,$compare="",$status="")
    {
        if(!empty($id)){
            if($compare === "multiple" && empty($status)){
                return [
                    'post_type' => 'evaluation',
                    'posts_per_page' => -1,
                    'meta_key' => 'skills_score',
                    // 'order'          => 'DESC',
                    'meta_query'     => [
                        [
                            'key'     => 'supervisor_id',
                            'value'   => $id,
                            'compare' => 'IN',
                        ],
                        [
                            'relation' => 'OR',
                            [
                                'key'     => 'agmstatus',
                                'compare' => 'NOT EXISTS', // If 'agmstatus' is not set, include the post
                            ],
                            [
                                'key'     => 'agmstatus',
                                'value'   => 'pennding',
                                'compare' => '!=', // Exclude posts where 'agmstatus' is 'pending'
                            ],
                        ],
                        
                    ],
                ];
            }elseif($compare === "multiple" && $status === "pending"){
                return [
                    'post_type'      => 'evaluation',
                    'posts_per_page' => -1,
                    'meta_key'       => 'skills_score',
                    // 'order'          => 'DESC',
                    'meta_query'     => [
                        [
                            'relation' => 'AND',
                            [
                                'key'     => 'supervisor_id',
                                'value'   => $id,
                                'compare' => 'IN',
                            ],
                            [
                                'key'     => 'agmstatus',
                                'value'   => 'pennding', // Fixed typo "pennding" to "pending"
                                'compare' => '=', // Changed '===' to valid '!=' for exclusion
                            ],
                        ],
                    ],
                ];
                
            }else{
                return [
                    'post_type' => 'evaluation',
                    'posts_per_page' => -1,
                    'meta_key' => 'skills_score',
                    // 'order'          => 'DESC',
                    'meta_query'     => [
                        [
                            'key'     => 'supervisor_id',
                            'value'   => $id,
                            'compare' => '=',
                        ],
                    ],
                ];
            }
        }
        
    }

    /**
     * Build file arguments based on the assigned user.
     *
     * @return array
     */
    public static function file_args($id)
    {
        return [
            'post_type' => 'file',
            'posts_per_page' => -1,
            'meta_query'     => [
                [
                    'key'     => '_assigned_user',
                    'value'   => $id,
                    'compare' => '=',
                ],
            ],
        ];
    }


    public static function get_manager_post_under_supervisor_evaluations($loginUserID) {
    
        if (empty($loginUserID)) {
            return new WP_Query(['post_type' => 'evaluation', 'post__in' => [0]]); // Return empty WP_Query
        }
    
        // Fetch all managers where meta_key `supervisor` matches the given supervisor ID
        $args = [
            'role__in'      => ['manager'], 
            'meta_query'    => [
                [
                    'key'     => 'supervisor',
                    'value'   => (int) $loginUserID, 
                    'compare' => '='
                ]
            ],
            'number'        => -1, 
            'fields'        => ['ID'] 
        ];
    
        $manager_users_query = new WP_User_Query($args);
        $manager_users = $manager_users_query->get_results();
        $manager_user_ids = wp_list_pluck($manager_users, 'ID');
    
    
        if (empty($manager_user_ids)) {
            return new WP_Query(['post_type' => 'evaluation', 'post__in' => [0]]); // Return empty WP_Query
        }
    
        // Query 1: Evaluations where "edited_by" is a manager
        $query_1 = new WP_Query([
            'post_type'      => 'evaluation',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => [
                [
                    'key'     => 'edited_by',
                    'value'   => $manager_user_ids, // Use all manager IDs
                    'compare' => 'IN' // Matches any of the manager IDs
                ]
            ]
        ]);
    
        // Query 2: Evaluations where "edited_by" does NOT exist but "associated_employee_id" is a manager
        $query_2 = new WP_Query([
            'post_type'      => 'evaluation',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => [
                'relation' => 'AND',
                [
                    'key'     => 'edited_by',
                    'compare' => 'NOT EXISTS'
                ],
                [
                    'key'     => 'associated_employee_id',
                    'value'   => $manager_user_ids, 
                    'compare' => 'IN'
                ]
            ]
        ]);
    
        // Merge both queries' results
        $merged_posts = array_merge($query_1->posts, $query_2->posts);
    
        // Remove duplicate posts
        $unique_posts = [];
        foreach ($merged_posts as $post) {
            $unique_posts[$post->ID] = $post; // Store posts by unique ID
        }
    
        $post_ids = array_keys($unique_posts); // Extract unique post IDs
    
    
        // Convert merged result back to WP_Query
        if (!empty($post_ids)) {
            return new WP_Query([
                'post_type'      => 'evaluation',
                'post_status'    => 'publish',
                'post__in'       => $post_ids, // Fetch only these IDs
                'orderby'        => 'post__in', // Maintain original order
                'posts_per_page' => -1
            ]);
        } else {
            return new WP_Query(['post_type' => 'evaluation', 'post__in' => [0]]); // Empty result fallback
        }
    }

    public static function get_all_manager_post_under_supervisor_evaluations($loginUserID,$date_query, $filter_user) {
    
        if (empty($loginUserID)) {
            return new WP_Query(['post_type' => 'evaluation', 'post__in' => [0]]); // Return empty WP_Query
        }
    
        // Fetch all managers where meta_key `supervisor` matches the given supervisor ID
        $args = [
            'role__in'      => ['manager'], 
            'meta_query'    => [
                [
                    'key'     => 'supervisor',
                    'value'   => (int) $loginUserID, 
                    'compare' => '='
                ]
            ],
            'number'        => -1, 
            'fields'        => ['ID'] 
        ];
    
        $manager_users_query = new WP_User_Query($args);
        $manager_users = $manager_users_query->get_results();
        if(empty($filter_user)){
            $manager_user_ids = wp_list_pluck($manager_users, 'ID');
        }else{
            $manager_user_ids = $filter_user;
        }
        
    
        if (empty($manager_user_ids)) {
            return new WP_Query(['post_type' => 'evaluation', 'post__in' => [0]]); // Return empty WP_Query
        }
    
        // Query 1: Evaluations where "edited_by" is a manager
        if(empty($filter_user)){
            $query_1 = new WP_Query([
                'post_type'      => 'evaluation',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => [
                    [
                        'key'     => 'edited_by',
                        'value'   => $manager_user_ids, // Use all manager IDs
                        'compare' => 'IN' // Matches any of the manager IDs
                    ]
                ],
                'date_query'     => $date_query,
            ]);
            // Query 2: Evaluations where "edited_by" does NOT exist but "associated_employee_id" is a manager
            $query_2 = new WP_Query([
                'post_type'      => 'evaluation',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => [
                    'relation' => 'AND',
                    [
                        'key'     => 'edited_by',
                        'compare' => 'NOT EXISTS'
                    ],
                    [
                        'key'     => 'associated_employee_id',
                        'value'   => $manager_user_ids, 
                        'compare' => 'IN'
                    ]
                ],
                'date_query'     => $date_query,
            ]);
        }else{
            $fetch_fillter_user = get_userdata($manager_user_ids);
            $meta_query[] = ['relation' => 'AND',[
                'key'     => 'associated_employee_id',
                'value'   => $manager_user_ids, 
                'compare' => 'IN'
            ]];
            if(array_intersect(['assistant_manager'], $fetch_fillter_user->roles)){
                $meta_query[] = [
                    'key'     => 'edited_by',
                    'compare' => 'EXISTS'
                ];
            }else{
                $meta_query[] = [
                    'key'     => 'edited_by',
                    'compare' => 'NOT EXISTS'
                ];
            }
            
            // Query 2: Evaluations where "edited_by" does NOT exist but "associated_employee_id" is a manager
            $query_2 = new WP_Query([
                'post_type'      => 'evaluation',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => $meta_query,
                'date_query'     => $date_query,
            ]);
        }
        
        
    
        // Merge both queries' results
        $merged_posts = empty($filter_user) ? array_merge($query_1->posts, $query_2->posts) :  $query_2->posts ;
    
        // Remove duplicate posts
        $unique_posts = [];
        foreach ($merged_posts as $post) {
            $unique_posts[$post->ID] = $post; // Store posts by unique ID
        }
    
        $post_ids = array_keys($unique_posts); // Extract unique post IDs
    
    
        // Convert merged result back to WP_Query
        if (!empty($post_ids)) {
            return new WP_Query([
                'post_type'      => 'evaluation',
                'post_status'    => 'publish',
                'post__in'       => $post_ids, // Fetch only these IDs
                'orderby'        => 'post__in', // Maintain original order
                'posts_per_page' => -1
            ]);
        } else {
            return new WP_Query(['post_type' => 'evaluation', 'post__in' => [0]]); // Empty result fallback
        }
    }
    
    
}

$ARGS = new ARGS();

?>
