#!/usr/bin/env bash
set -eu

# Keep paths relative to the project root in the temporary PHPUnit config.
config=$(mktemp ./phpunit-XXXXXXXX.xml)
log=$(mktemp)
trap 'rm -f "$config" "$log"' EXIT
sed 's/convertDeprecationsToExceptions="true"/convertDeprecationsToExceptions="false"/' phpunit.xml > "$config"
php -d error_reporting=-1 -d display_errors=0 -d log_errors=1 -d error_log="$log" \
    vendor/bin/phpunit -c "$config" --do-not-cache-result

# Include generated fixtures and code evaluated by PropelQuickBuilder.
awk '
    /PHP Deprecated:/ && / in .*\/(runtime\/lib|generator\/lib|test\/fixtures\/[^ ]+\/build)\// {
        sub(/^.*PHP Deprecated: +/, "")
        # PHP 8.1-8.4 baseline
        if (/^Creation of dynamic property (AggregateCommentQuery|AggregateItemQuery|ContestBookstoreContestEntryQuery|Table3|ForeignKey|ConcreteInheritance(Parent)?Behavior|(NestedSet|Sortable|Versionable)Behavior(Object|Peer|Query)BuilderModifier)::/ ||
            /^Return type of (BaseCategoryNestedSet|BasePageNestedSet|NestedSetRecursiveIterator|PropelOnDemandCollection)::.* should either be compatible with / ||
            /^(DOMDocument::createTextNode|file_exists|parse_url|strlen|strspn|strtok|strtolower|strtoupper|Transliterator::transliterate|trim)\(\): Passing null to parameter #1 / ||
            /^ctype_digit\(\): Argument of type (int|float) will be interpreted as string in the future/ ||
            /^Function strftime\(\) is deprecated since 8.1/ ||
            /^str_getcsv\(\): the \$escape parameter must be provided/) {
            known++
        } else {
            unexpected[$0]++
        }
    }
    END {
        if (NR == 0) {
            print "PHP error log is empty. Check error_reporting and log_errors."
            exit 1
        }
        print known + 0, "baseline deprecations"
        for (message in unexpected) print unexpected[message], message
        exit length(unexpected) > 0
    }
' "$log"
