<?php
/**
 * Checks that code is indented correctly, including property hooks and an anonymous class with attributes.
 *
 * This is a fork of Generic.WhiteSpace.ScopeIndent from PHP_CodeSniffer 4.0.4. It isn't a subclass, as every change is
 * inside process(), which is one long method with no smaller one to override. The changes:
 * - Property hooks (PHP 8.4): PHP_CodeSniffer's tokenizer doesn't recognise property hook braces as scope openers, so
 *   the hook list braces and hook body braces are tracked separately, using PropertyHookHelper::findHookScopes().
 * - Markup: the code in a PHP block may be indented once past its opening tag, and a closing tag's indent isn't
 *   checked, as PER Coding Style 3.1 has no rule on either.
 * - An opening tag's indent isn't checked. White space before it is outside the PHP tags, so PHP outputs it, and adding
 *   some between a `switch` and its first `case` is a parse error.
 * - An anonymous class with attributes, after `new` on an earlier line, is indented once from that line (section 8).
 * - A line starting a `match` arm is indented exactly once past the line of the match's opening brace (section 5.2).
 * - A body's first line is indented exactly once past the line of its opening brace, or of the `)` that brace
 *   follows (sections 2.4 and 5). After a return type, it's measured from the line the parameter or `use` list opens
 *   on, as the type may be split over lines.
 * - A comment on its own line between an array's elements is indented exactly once past the line the array opens on,
 *   as Generic.Arrays.ArrayIndent sets for the elements, which it doesn't check comments with.
 * - A line inside a block comment, after its first, isn't checked. Only the comment's first line is placed like code,
 *   and the lines after it are placed against that one, which is left to a sniff for comments.
 * - A `phpcs:set` for this sniff's own code sets its `exact` property, as one for the original's code does.
 * - The jump over a scope on one line never moves back. After a braced `case` body, the next label's closer is the
 *   `}` before it, so the original never finished, as in `} default:`.
 * - A `case` that falls through to one with a braced body is read as sharing its closer, as any other fall-through is.
 *   The braced case's closer is its `}`, not the shared `break`, so the original wanted its label, its body and its
 *   `}` indented once more, and its fix never finished.
 * - The closing brace of a block in a `case` or `default` isn't checked when statements follow it in the same case.
 *   PHP_CodeSniffer reads the block as the case's whole body, so the original wanted the `}` level with `case`, and
 *   its fix left the statements after it indented wrongly. PER doesn't forbid the braces. Jumbo's RemoveUnnecessaryCode
 *   reports them as UnnecessaryBraces.
 *
 * Apart from the namespace and the imports of LayoutHelper and PropertyHookHelper, every change from upstream is marked with a "Jumbo:"
 * comment, so a diff against the upstream file shows only these. To update the fork to a new PHP_CodeSniffer release,
 * copy the new upstream file, re-apply the marked changes, and run the tests.
 *
 * @author    Greg Sherwood <gsherwood@squiz.net>
 * @copyright 2006-2023 Squiz Pty Ltd (ABN 77 084 670 600)
 * @copyright 2023 PHPCSStandards and contributors
 * @license   https://github.com/PHPCSStandards/PHP_CodeSniffer/blob/HEAD/licence.txt BSD Licence
 */

namespace Jumbo\Sniffs\WhiteSpace;

use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHP_CodeSniffer\Util\Writers\StatusWriter;

class ScopeIndentSniff implements Sniff
{

    /**
     * The number of spaces code should be indented.
     *
     * @var integer
     */
    public $indent = 4;

    /**
     * Does the indent need to be exactly right?
     *
     * If TRUE, indent needs to be exactly $indent spaces. If FALSE,
     * indent needs to be at least $indent spaces (but can be more).
     *
     * @var boolean
     */
    public $exact = false;

    /**
     * Should tabs be used for indenting?
     *
     * If TRUE, fixes will be made using tabs instead of spaces.
     * The size of each tab is important, so it should be specified
     * using the --tab-width CLI argument.
     *
     * @var boolean
     */
    public $tabIndent = false;

    /**
     * The --tab-width CLI value that is being used.
     *
     * @var integer
     */
    private $tabWidth = null;

    /**
     * List of tokens not needing to be checked for indentation.
     *
     * Useful to allow Sniffs based on this to easily ignore/skip some
     * tokens from verification. For example, inline HTML sections
     * or PHP open/close tags can escape from here and have their own
     * rules elsewhere.
     *
     * @var int[]
     */
    public $ignoreIndentationTokens = [];

    /**
     * List of tokens not needing to be checked for indentation.
     *
     * This is a cached copy of the public version of this var, which
     * can be set in a ruleset file, and some core ignored tokens.
     *
     * @var array<int|string, bool>
     */
    private $ignoreIndentation = [];

    /**
     * Any scope openers that should not cause an indent.
     *
     * @var int[]
     */
    protected $nonIndentingScopes = [];

    /**
     * Show debug output for this sniff.
     *
     * @var boolean
     */
    private $debug = false;

    /**
     * Jumbo: property hook scopes for the current file, mapping each opener position to its closer position.
     *
     * @var array<int, int>
     */
    private $propertyHookScopes = [];


    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register()
    {
        return [T_OPEN_TAG];
    }


    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile All the tokens found in the document.
     * @param int                         $stackPtr  The position of the current token
     *                                               in the stack passed in $tokens.
     *
     * @return int
     */
    public function process(File $phpcsFile, int $stackPtr)
    {
        // Jumbo: build the property hook scope map for this file.
        $this->propertyHookScopes = PropertyHookHelper::findHookScopes($phpcsFile);

        $debug = Config::getConfigData('scope_indent_debug');
        if ($debug !== null) {
            $this->debug = (bool) $debug;
        }

        if ($this->tabWidth === null) {
            if (isset($phpcsFile->config->tabWidth) === false || $phpcsFile->config->tabWidth === 0) {
                // Jumbo: with no tab width set, a tab stop comes every indent, as in
                // Jumbo.PHP.DisallowInvisibleCharacters, which fixes every tab.
                $this->tabWidth = max(1, (int) $this->indent);
            } else {
                $this->tabWidth = $phpcsFile->config->tabWidth;
            }
        }

        $lastOpenTag       = $stackPtr;
        $lastCloseTag      = null;
        $openScopes        = [];
        $adjustments       = [];
        $setIndents        = [];
        $disableExactStack = [];
        $disableExactEnd   = 0;

        // Jumbo: the property hook scopes currently open, mapping each closer position to its opener position.
        $openPropertyHooks = [];

        $tokens  = $phpcsFile->getTokens();
        $first   = $phpcsFile->findFirstOnLine(T_INLINE_HTML, $stackPtr);
        $trimmed = ltrim($tokens[$first]['content']);
        if ($trimmed === '') {
            $currentIndent = ($tokens[$stackPtr]['column'] - 1);
        } else {
            $currentIndent = (strlen($tokens[$first]['content']) - strlen($trimmed));
        }

        // Jumbo: the file's first opening tag gets an indent divisible by the expected indent too, as a later one does.
        $currentIndent = (int) (ceil($currentIndent / $this->indent) * $this->indent);

        // Jumbo: the code in a block may be indented once past its opening tag.
        if ($this->isBlockIndentedPastTag($phpcsFile, $stackPtr, $currentIndent) === true) {
            $currentIndent += $this->indent;
        }

        if ($this->debug === true) {
            $line = $tokens[$stackPtr]['line'];
            StatusWriter::writeNewline();
            StatusWriter::write("Start with token $stackPtr on line $line with indent $currentIndent");
        }

        if (empty($this->ignoreIndentation) === true) {
            // Jumbo: an opening tag isn't checked either, as PHP outputs any white space before it. The code after it is
            // still measured from it.
            $this->ignoreIndentation = [T_INLINE_HTML => true, T_OPEN_TAG => true, T_OPEN_TAG_WITH_ECHO => true];
            foreach ($this->ignoreIndentationTokens as $token) {
                if (is_int($token) === false) {
                    if (defined($token) === false) {
                        continue;
                    }

                    $token = constant($token);
                }

                $this->ignoreIndentation[$token] = true;
            }
        }

        $this->exact     = (bool) $this->exact;
        $this->tabIndent = (bool) $this->tabIndent;

        $checkAnnotations = $phpcsFile->config->annotations;

        for ($i = ($stackPtr + 1); $i < $phpcsFile->numTokens; $i++) {
            if ($i === false) {
                // Something has gone very wrong; maybe a parse error.
                break;
            }

            // Jumbo: check for a property hook opener.
            if (isset($this->propertyHookScopes[$i]) === true) {
                $closer = $this->propertyHookScopes[$i];
                if ($tokens[$i]['line'] !== $tokens[$closer]['line']) {
                    if ($this->debug === true) {
                        $line = $tokens[$i]['line'];
                        StatusWriter::write("Open property hook scope on line $line");
                    }

                    $currentIndent += $this->indent;
                    $setIndents[$i] = $currentIndent;
                    $openPropertyHooks[$closer] = $i;

                    if ($this->debug === true) {
                        StatusWriter::write("=> indent set to $currentIndent by property hook opener $i", 1);
                    }
                }
            }

            if ($checkAnnotations === true
                && $tokens[$i]['code'] === T_PHPCS_SET
                && isset($tokens[$i]['sniffCode']) === true
                // Jumbo: also accept this sniff's own code.
                && ($tokens[$i]['sniffCode'] === 'Generic.WhiteSpace.ScopeIndent'
                || $tokens[$i]['sniffCode'] === 'Jumbo.WhiteSpace.ScopeIndent')
                && $tokens[$i]['sniffProperty'] === 'exact'
            ) {
                $value = $tokens[$i]['sniffPropertyValue'];
                if ($value === 'true') {
                    $value = true;
                } elseif ($value === 'false') {
                    $value = false;
                } else {
                    $value = (bool) $value;
                }

                $this->exact = $value;

                if ($this->debug === true) {
                    $line = $tokens[$i]['line'];
                    if ($this->exact === true) {
                        $value = 'true';
                    } else {
                        $value = 'false';
                    }

                    StatusWriter::write("* token $i on line $line set exact flag to $value *");
                }
            }

            $checkToken  = null;
            $checkIndent = null;

            /*
                Don't check indents exactly between parenthesis or arrays as they
                tend to have custom rules, such as with multi-line function calls
                and control structure conditions.
            */

            $exact = $this->exact;

            if ($tokens[$i]['code'] === T_OPEN_PARENTHESIS
                && isset($tokens[$i]['parenthesis_closer']) === true
            ) {
                $disableExactStack[$tokens[$i]['parenthesis_closer']] = $tokens[$i]['parenthesis_closer'];
                $disableExactEnd = max($disableExactEnd, $tokens[$i]['parenthesis_closer']);
                if ($this->debug === true) {
                    $line = $tokens[$i]['line'];
                    $type = $tokens[$disableExactEnd]['type'];
                    StatusWriter::write("Opening parenthesis found on line $line");
                    StatusWriter::write("=> disabling exact indent checking until $disableExactEnd ($type)", 1);
                }
            }

            if ($exact === true && $i < $disableExactEnd) {
                $exact = false;
            }

            // Detect line changes and figure out where the indent is.
            if ($tokens[$i]['column'] === 1) {
                $trimmed = ltrim($tokens[$i]['content']);
                if ($trimmed === '') {
                    if (isset($tokens[($i + 1)]) === true
                        && $tokens[$i]['line'] === $tokens[($i + 1)]['line']
                    ) {
                        $checkToken  = ($i + 1);
                        $tokenIndent = ($tokens[($i + 1)]['column'] - 1);
                    }
                } else {
                    $checkToken  = $i;
                    $tokenIndent = (strlen($tokens[$i]['content']) - strlen($trimmed));
                }
            }

            // Closing parenthesis should just be indented to at least
            // the same level as where they were opened (but can be more).
            if (($checkToken !== null
                && $tokens[$checkToken]['code'] === T_CLOSE_PARENTHESIS
                && isset($tokens[$checkToken]['parenthesis_opener']) === true)
                || ($tokens[$i]['code'] === T_CLOSE_PARENTHESIS
                && isset($tokens[$i]['parenthesis_opener']) === true)
            ) {
                if ($checkToken !== null) {
                    $parenCloser = $checkToken;
                } else {
                    $parenCloser = $i;
                }

                if ($this->debug === true) {
                    $line = $tokens[$i]['line'];
                    StatusWriter::write("Closing parenthesis found on line $line");
                }

                $parenOpener = $tokens[$parenCloser]['parenthesis_opener'];
                if ($tokens[$parenCloser]['line'] !== $tokens[$parenOpener]['line']) {
                    $parens = 0;
                    if (isset($tokens[$parenCloser]['nested_parenthesis']) === true
                        && empty($tokens[$parenCloser]['nested_parenthesis']) === false
                    ) {
                        $parens = $tokens[$parenCloser]['nested_parenthesis'];
                        end($parens);
                        $parens = key($parens);
                        if ($this->debug === true) {
                            $line = $tokens[$parens]['line'];
                            StatusWriter::write("* token has nested parenthesis $parens on line $line *", 1);
                        }
                    }

                    $condition = 0;
                    if (isset($tokens[$parenCloser]['conditions']) === true
                        && empty($tokens[$parenCloser]['conditions']) === false
                        && (isset($tokens[$parenCloser]['parenthesis_owner']) === false
                        || $parens > 0)
                    ) {
                        $condition = $tokens[$parenCloser]['conditions'];
                        end($condition);
                        $condition = key($condition);
                        if ($this->debug === true) {
                            $line = $tokens[$condition]['line'];
                            $type = $tokens[$condition]['type'];
                            StatusWriter::write("* token is inside condition $condition ($type) on line $line *", 1);
                        }
                    }

                    if ($parens > $condition) {
                        if ($this->debug === true) {
                            StatusWriter::write('* using parenthesis *', 1);
                        }

                        $parenOpener = $parens;
                        $condition   = 0;
                    } elseif ($condition > 0) {
                        if ($this->debug === true) {
                            StatusWriter::write('* using condition *', 1);
                        }

                        $parenOpener = $condition;
                        $parens      = 0;
                    }

                    $exact = false;

                    $lastOpenTagConditions = array_keys($tokens[$lastOpenTag]['conditions']);
                    $lastOpenTagCondition  = array_pop($lastOpenTagConditions);

                    if ($condition > 0 && $lastOpenTagCondition === $condition) {
                        if ($this->debug === true) {
                            StatusWriter::write('* open tag is inside condition; using open tag *', 1);
                        }

                        $first = $phpcsFile->findFirstOnLine([T_WHITESPACE, T_INLINE_HTML], $lastOpenTag, true);
                        if ($this->debug === true) {
                            $line = $tokens[$first]['line'];
                            $type = $tokens[$first]['type'];
                            StatusWriter::write("* first token on line $line is $first ($type) *", 1);
                        }

                        $checkIndent = ($tokens[$first]['column'] - 1);
                        if (isset($adjustments[$condition]) === true) {
                            $checkIndent += $adjustments[$condition];
                        }

                        $currentIndent = $checkIndent;

                        if ($this->debug === true) {
                            $type = $tokens[$lastOpenTag]['type'];
                            StatusWriter::write("=> checking indent of $checkIndent; main indent set to $currentIndent by token $lastOpenTag ($type)", 1);
                        }
                    } elseif ($condition > 0
                        && isset($tokens[$condition]['scope_opener']) === true
                        && isset($setIndents[$tokens[$condition]['scope_opener']]) === true
                    ) {
                        $checkIndent = $setIndents[$tokens[$condition]['scope_opener']];
                        if (isset($adjustments[$condition]) === true) {
                            $checkIndent += $adjustments[$condition];
                        }

                        $currentIndent = $checkIndent;

                        if ($this->debug === true) {
                            $type = $tokens[$condition]['type'];
                            StatusWriter::write("=> checking indent of $checkIndent; main indent set to $currentIndent by token $condition ($type)", 1);
                        }
                    } else {
                        $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $parenOpener, true);

                        $checkIndent = ($tokens[$first]['column'] - 1);
                        if (isset($adjustments[$first]) === true) {
                            $checkIndent += $adjustments[$first];
                        }

                        if ($this->debug === true) {
                            $line = $tokens[$first]['line'];
                            $type = $tokens[$first]['type'];
                            StatusWriter::write("* first token on line $line is $first ($type) *", 1);
                        }

                        if ($first === $tokens[$parenCloser]['parenthesis_opener']
                            && $tokens[($first - 1)]['line'] === $tokens[$first]['line']
                        ) {
                            // This is unlikely to be the start of the statement, so look
                            // back further to find it.
                            $first--;
                            if ($this->debug === true) {
                                $line = $tokens[$first]['line'];
                                $type = $tokens[$first]['type'];
                                StatusWriter::write('* first token is the parenthesis opener *', 1);
                                StatusWriter::write("* amended first token is $first ($type) on line $line *", 1);
                            }
                        }

                        $prev = $phpcsFile->findStartOfStatement($first, T_COMMA);
                        if ($prev !== $first) {
                            // This is not the start of the statement.
                            if ($this->debug === true) {
                                $line = $tokens[$prev]['line'];
                                $type = $tokens[$prev]['type'];
                                StatusWriter::write("* previous is $type on line $line *", 1);
                            }

                            $first = $phpcsFile->findFirstOnLine([T_WHITESPACE, T_INLINE_HTML], $prev, true);
                            if ($first !== false) {
                                $prev  = $phpcsFile->findStartOfStatement($first, T_COMMA);
                                $first = $phpcsFile->findFirstOnLine([T_WHITESPACE, T_INLINE_HTML], $prev, true);
                            } else {
                                $first = $prev;
                            }

                            if ($this->debug === true) {
                                $line = $tokens[$first]['line'];
                                $type = $tokens[$first]['type'];
                                StatusWriter::write("* amended first token is $first ($type) on line $line *", 1);
                            }
                        }

                        if (isset($tokens[$first]['scope_closer']) === true
                            && $tokens[$first]['scope_closer'] === $first
                        ) {
                            if ($this->debug === true) {
                                StatusWriter::write('* first token is a scope closer *', 1);
                            }

                            if (isset($tokens[$first]['scope_condition']) === true) {
                                $scopeCloser = $first;
                                $first       = $phpcsFile->findFirstOnLine(T_WHITESPACE, $tokens[$scopeCloser]['scope_condition'], true);

                                $currentIndent = ($tokens[$first]['column'] - 1);
                                if (isset($adjustments[$first]) === true) {
                                    $currentIndent += $adjustments[$first];
                                }

                                // Make sure it is divisible by our expected indent.
                                if ($tokens[$tokens[$scopeCloser]['scope_condition']]['code'] !== T_CLOSURE) {
                                    $currentIndent = (int) (ceil($currentIndent / $this->indent) * $this->indent);
                                }

                                $setIndents[$first] = $currentIndent;

                                if ($this->debug === true) {
                                    $type = $tokens[$first]['type'];
                                    StatusWriter::write("=> indent set to $currentIndent by token $first ($type)", 1);
                                }
                            }
                        } else {
                            // Don't force current indent to be divisible because there could be custom
                            // rules in place between parenthesis, such as with arrays.
                            $currentIndent = ($tokens[$first]['column'] - 1);
                            if (isset($adjustments[$first]) === true) {
                                $currentIndent += $adjustments[$first];
                            }

                            $setIndents[$first] = $currentIndent;

                            if ($this->debug === true) {
                                $type = $tokens[$first]['type'];
                                StatusWriter::write("=> checking indent of $checkIndent; main indent set to $currentIndent by token $first ($type)", 1);
                            }
                        }
                    }
                } elseif ($this->debug === true) {
                    StatusWriter::write(' * ignoring single-line definition *', 1);
                }
            }

            // Closing short array bracket should just be indented to at least
            // the same level as where it was opened (but can be more).
            if ($tokens[$i]['code'] === T_CLOSE_SHORT_ARRAY
                || ($checkToken !== null
                && $tokens[$checkToken]['code'] === T_CLOSE_SHORT_ARRAY)
            ) {
                if ($checkToken !== null) {
                    $arrayCloser = $checkToken;
                } else {
                    $arrayCloser = $i;
                }

                if ($this->debug === true) {
                    $line = $tokens[$arrayCloser]['line'];
                    StatusWriter::write("Closing short array bracket found on line $line");
                }

                $arrayOpener = $tokens[$arrayCloser]['bracket_opener'];
                if ($tokens[$arrayCloser]['line'] !== $tokens[$arrayOpener]['line']) {
                    $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $arrayOpener, true);
                    $exact = false;

                    if ($this->debug === true) {
                        $line = $tokens[$first]['line'];
                        $type = $tokens[$first]['type'];
                        StatusWriter::write("* first token on line $line is $first ($type) *", 1);
                    }

                    if ($first === $tokens[$arrayCloser]['bracket_opener']) {
                        // This is unlikely to be the start of the statement, so look
                        // back further to find it.
                        $first--;
                    }

                    $prev = $phpcsFile->findStartOfStatement($first, [T_COMMA, T_DOUBLE_ARROW]);
                    if ($prev !== $first) {
                        // This is not the start of the statement.
                        if ($this->debug === true) {
                            $line = $tokens[$prev]['line'];
                            $type = $tokens[$prev]['type'];
                            StatusWriter::write("* previous is $type on line $line *", 1);
                        }

                        $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $prev, true);
                        $prev  = $phpcsFile->findStartOfStatement($first, [T_COMMA, T_DOUBLE_ARROW]);
                        $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $prev, true);
                        if ($this->debug === true) {
                            $line = $tokens[$first]['line'];
                            $type = $tokens[$first]['type'];
                            StatusWriter::write("* amended first token is $first ($type) on line $line *", 1);
                        }
                    } elseif ($tokens[$first]['code'] === T_WHITESPACE) {
                        $first = $phpcsFile->findNext(T_WHITESPACE, ($first + 1), null, true);
                    }

                    $checkIndent = ($tokens[$first]['column'] - 1);
                    if (isset($adjustments[$first]) === true) {
                        $checkIndent += $adjustments[$first];
                    }

                    if (isset($tokens[$first]['scope_closer']) === true
                        && $tokens[$first]['scope_closer'] === $first
                    ) {
                        // The first token is a scope closer and would have already
                        // been processed and set the indent level correctly, so
                        // don't adjust it again.
                        if ($this->debug === true) {
                            StatusWriter::write('* first token is a scope closer; ignoring closing short array bracket *', 1);
                        }

                        if (isset($setIndents[$first]) === true) {
                            $currentIndent = $setIndents[$first];
                            if ($this->debug === true) {
                                StatusWriter::write("=> indent reset to $currentIndent", 1);
                            }
                        }
                    } else {
                        // Don't force current indent to be divisible because there could be custom
                        // rules in place for arrays.
                        $currentIndent = ($tokens[$first]['column'] - 1);
                        if (isset($adjustments[$first]) === true) {
                            $currentIndent += $adjustments[$first];
                        }

                        $setIndents[$first] = $currentIndent;

                        if ($this->debug === true) {
                            $type = $tokens[$first]['type'];
                            StatusWriter::write("=> checking indent of $checkIndent; main indent set to $currentIndent by token $first ($type)", 1);
                        }
                    }
                } elseif ($this->debug === true) {
                    StatusWriter::write(' * ignoring single-line definition *', 1);
                }
            }

            // Adjust lines within scopes while auto-fixing.
            if ($checkToken !== null
                && $exact === false
                // Jumbo: an opening tag isn't moved with the scope it's in.
                && in_array($tokens[$checkToken]['code'], [T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO], true) === false
                && (empty($tokens[$checkToken]['conditions']) === false
                || (isset($tokens[$checkToken]['scope_opener']) === true
                && $tokens[$checkToken]['scope_opener'] === $checkToken))
            ) {
                if (empty($tokens[$checkToken]['conditions']) === false) {
                    $condition = $tokens[$checkToken]['conditions'];
                    end($condition);
                    $condition = key($condition);
                } else {
                    $condition = $tokens[$checkToken]['scope_condition'];
                }

                $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $condition, true);

                if (isset($adjustments[$first]) === true
                    && (($adjustments[$first] < 0 && $tokenIndent > $currentIndent)
                    || ($adjustments[$first] > 0 && $tokenIndent < $currentIndent))
                ) {
                    $length = ($tokenIndent + $adjustments[$first]);

                    // When fixing, we're going to adjust the indent of this line
                    // here automatically, so use this new padding value when
                    // comparing the expected padding to the actual padding.
                    if ($phpcsFile->fixer->enabled === true) {
                        $tokenIndent = $length;
                        $this->adjustIndent($phpcsFile, $checkToken, $length, $adjustments[$first]);
                    }

                    if ($this->debug === true) {
                        $line = $tokens[$checkToken]['line'];
                        $type = $tokens[$checkToken]['type'];
                        StatusWriter::write("Indent adjusted to $length for $type on line $line");
                    }

                    $adjustments[$checkToken] = $adjustments[$first];

                    if ($this->debug === true) {
                        $line = $tokens[$checkToken]['line'];
                        $type = $tokens[$checkToken]['type'];
                        StatusWriter::write('=> add adjustment of ' . $adjustments[$checkToken] . " for token $checkToken ($type) on line $line", 1);
                    }
                }
            }

            // Scope closers reset the required indent to the same level as the opening condition.
            if (($checkToken !== null
                && (isset($openScopes[$checkToken]) === true
                || (isset($tokens[$checkToken]['scope_condition']) === true
                && isset($tokens[$checkToken]['scope_closer']) === true
                && $tokens[$checkToken]['scope_closer'] === $checkToken
                && $tokens[$checkToken]['line'] !== $tokens[$tokens[$checkToken]['scope_opener']]['line'])))
                || ($checkToken === null
                && isset($openScopes[$i]) === true)
            ) {
                if ($this->debug === true) {
                    if ($checkToken === null) {
                        $type = $tokens[$tokens[$i]['scope_condition']]['type'];
                        $line = $tokens[$i]['line'];
                    } else {
                        $type = $tokens[$tokens[$checkToken]['scope_condition']]['type'];
                        $line = $tokens[$checkToken]['line'];
                    }

                    StatusWriter::write("Close scope ($type) on line $line");
                }

                $scopeCloser = $checkToken;
                if ($scopeCloser === null) {
                    $scopeCloser = $i;
                }

                $conditionToken = array_pop($openScopes);
                if ($this->debug === true && $conditionToken !== null) {
                    $line = $tokens[$conditionToken]['line'];
                    $type = $tokens[$conditionToken]['type'];
                    StatusWriter::write("=> removed open scope $conditionToken ($type) on line $line", 1);
                }

                if (isset($tokens[$scopeCloser]['scope_condition']) === true) {
                    $first = $phpcsFile->findFirstOnLine([T_WHITESPACE, T_INLINE_HTML], $tokens[$scopeCloser]['scope_condition'], true);
                    if ($this->debug === true) {
                        $line = $tokens[$first]['line'];
                        $type = $tokens[$first]['type'];
                        StatusWriter::write("* first token is $first ($type) on line $line *", 1);
                    }

                    while ($tokens[$first]['code'] === T_CONSTANT_ENCAPSED_STRING
                        && $tokens[($first - 1)]['code'] === T_CONSTANT_ENCAPSED_STRING
                    ) {
                        $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, ($first - 1), true);
                        if ($this->debug === true) {
                            $line = $tokens[$first]['line'];
                            $type = $tokens[$first]['type'];
                            StatusWriter::write("* found multi-line string; amended first token is $first ($type) on line $line *", 1);
                        }
                    }

                    $currentIndent = ($tokens[$first]['column'] - 1);
                    if (isset($adjustments[$first]) === true) {
                        $currentIndent += $adjustments[$first];
                    }

                    $setIndents[$scopeCloser] = $currentIndent;

                    if ($this->debug === true) {
                        $type = $tokens[$scopeCloser]['type'];
                        StatusWriter::write("=> indent set to $currentIndent by token $scopeCloser ($type)", 1);
                    }

                    // We only check the indent of scope closers if they are
                    // curly braces because other constructs tend to have different rules.
                    if ($tokens[$scopeCloser]['code'] === T_CLOSE_CURLY_BRACKET) {
                        $exact = true;
                    } else {
                        $checkToken = null;
                    }
                }
            }

            if ($checkToken !== null
                && isset(Tokens::SCOPE_OPENERS[$tokens[$checkToken]['code']]) === true
                && in_array($tokens[$checkToken]['code'], $this->nonIndentingScopes, true) === false
                && isset($tokens[$checkToken]['scope_opener']) === true
            ) {
                $exact = true;

                if ($disableExactEnd > $checkToken) {
                    foreach ($disableExactStack as $disableExactStackEnd) {
                        if ($disableExactStackEnd < $checkToken) {
                            continue;
                        }

                        if ($tokens[$checkToken]['conditions'] === $tokens[$disableExactStackEnd]['conditions']) {
                            $exact = false;
                            break;
                        }
                    }
                }

                $lastOpener = null;
                if (empty($openScopes) === false) {
                    end($openScopes);
                    $lastOpener = current($openScopes);
                }

                // A scope opener that shares a closer with another token (like multiple
                // CASEs using the same BREAK) needs to reduce the indent level so its
                // indent is checked correctly. It will then increase the indent again
                // (as all openers do) after being checked.
                // Jumbo: a case that falls through to one with a braced body doesn't share its closer, as the braced
                // case's closer is its `}`. Its own closer is still after the next label, so the label is placed the
                // same way.
                $caseTokens      = [T_CASE, T_DEFAULT];
                $isFallThrough   = $lastOpener !== null
                    && isset($tokens[$lastOpener]['scope_closer']) === true
                    && in_array($tokens[$lastOpener]['code'], $caseTokens, true) === true
                    && in_array($tokens[$checkToken]['code'], $caseTokens, true) === true
                    && $tokens[$lastOpener]['scope_closer'] > $checkToken;
                // Jumbo: end of change.
                if ($lastOpener !== null
                    && isset($tokens[$lastOpener]['scope_closer']) === true
                    && $tokens[$lastOpener]['level'] === $tokens[$checkToken]['level']
                    // Jumbo: also a fall-through case, as above.
                    && ($tokens[$lastOpener]['scope_closer'] === $tokens[$checkToken]['scope_closer']
                    || $isFallThrough === true)
                ) {
                    $currentIndent          -= $this->indent;
                    $setIndents[$lastOpener] = $currentIndent;
                    if ($this->debug === true) {
                        $line = $tokens[$i]['line'];
                        $type = $tokens[$lastOpener]['type'];
                        StatusWriter::write("Shared closer found on line $line");
                        StatusWriter::write("=> indent set to $currentIndent by token $lastOpener ($type)", 1);
                    }
                }

                if ($tokens[$checkToken]['code'] === T_CLOSURE
                    && $tokenIndent > $currentIndent
                ) {
                    // The opener is indented more than needed, which is fine.
                    // But just check that it is divisible by our expected indent.
                    $checkIndent = (int) (ceil($tokenIndent / $this->indent) * $this->indent);
                    $exact       = false;

                    if ($this->debug === true) {
                        $line = $tokens[$i]['line'];
                        StatusWriter::write("Closure found on line $line");
                        StatusWriter::write("=> checking indent of $checkIndent; main indent remains at $currentIndent", 1);
                    }
                }
            }

            // Method prefix indentation has to be exact or else it will break
            // the rest of the function declaration, and potentially future ones.
            if ($checkToken !== null
                && isset(Tokens::METHOD_MODIFIERS[$tokens[$checkToken]['code']]) === true
                && $tokens[($checkToken + 1)]['code'] !== T_DOUBLE_COLON
            ) {
                $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($checkToken + 1), null, true);
                if ($next === false
                    || ($tokens[$next]['code'] !== T_CLOSURE
                    && $tokens[$next]['code'] !== T_VARIABLE
                    && $tokens[$next]['code'] !== T_FN)
                ) {
                    $isMethodPrefix = true;
                    if (isset($tokens[$checkToken]['nested_parenthesis']) === true) {
                        $parentheses = $tokens[$checkToken]['nested_parenthesis'];
                        $parentheses = array_keys($parentheses);
                        $deepestOpen = array_pop($parentheses);
                        if (isset($tokens[$deepestOpen]['parenthesis_owner']) === true
                            && $tokens[$tokens[$deepestOpen]['parenthesis_owner']]['code'] === T_FUNCTION
                        ) {
                            // This is constructor property promotion and not a method prefix.
                            $isMethodPrefix = false;
                        }
                    }

                    if ($isMethodPrefix === true) {
                        if ($this->debug === true) {
                            $line = $tokens[$checkToken]['line'];
                            $type = $tokens[$checkToken]['type'];
                            StatusWriter::write("* method prefix ($type) found on line $line; indent set to exact *", 1);
                        }

                        $exact = true;
                    }
                }
            }

            // Open PHP tags needs to be indented to exact column positions
            // so they don't cause problems with indent checks for the code
            // within them, but they don't need to line up with the current indent
            // in most cases.
            if ($checkToken !== null
                && ($tokens[$checkToken]['code'] === T_OPEN_TAG
                || $tokens[$checkToken]['code'] === T_OPEN_TAG_WITH_ECHO)
            ) {
                $checkIndent = ($tokens[$checkToken]['column'] - 1);

                // If we are re-opening a block that was closed in the same
                // scope as us, then reset the indent back to what the scope opener
                // set instead of using whatever indent this open tag has set.
                if (empty($tokens[$checkToken]['conditions']) === false) {
                    $close = $phpcsFile->findPrevious(T_CLOSE_TAG, ($checkToken - 1));
                    if ($close !== false
                        && $tokens[$checkToken]['conditions'] === $tokens[$close]['conditions']
                    ) {
                        $conditions    = array_keys($tokens[$checkToken]['conditions']);
                        $lastCondition = array_pop($conditions);
                        $lastOpener    = $tokens[$lastCondition]['scope_opener'];
                        $lastCloser    = $tokens[$lastCondition]['scope_closer'];
                        if ($tokens[$lastCloser]['line'] !== $tokens[$checkToken]['line']
                            && isset($setIndents[$lastOpener]) === true
                        ) {
                            $checkIndent = $setIndents[$lastOpener];
                        }
                    }
                }
            }

            // Jumbo: a close tag's indent isn't checked, as PER Coding Style 3.1 has no rule on it. The original
            // requires an exact indent. Jumbo.PHP.EmbeddedPhp requires one level with the open tag.
            if ($checkToken !== null && $tokens[$checkToken]['code'] === T_CLOSE_TAG) {
                $checkToken = null;
            }

            // Special case for ELSE statements that are not on the same
            // line as the previous IF statements closing brace. They still need
            // to have the same indent or it will break code after the block.
            if ($checkToken !== null && $tokens[$checkToken]['code'] === T_ELSE) {
                $exact = true;
            }

            // Don't perform strict checking on chained method calls since they
            // are often covered by custom rules.
            // Jumbo: nor on a static one, whose `::` can start a line too.
            if ($checkToken !== null
                && ($tokens[$checkToken]['code'] === T_OBJECT_OPERATOR
                || $tokens[$checkToken]['code'] === T_NULLSAFE_OBJECT_OPERATOR
                || $tokens[$checkToken]['code'] === T_DOUBLE_COLON)
                && $exact === true
            ) {
                $exact = false;
            }

            if ($checkIndent === null) {
                $checkIndent = $currentIndent;
            }

            // Jumbo: an anonymous class with attributes, after `new` on an earlier line, is indented once from that
            // line, as PER Coding Style 3.1, section 8, requires. Its body and closing brace follow from it.
            if ($checkToken !== null && $tokens[$checkToken]['code'] === T_ANON_CLASS) {
                $newPtr = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($checkToken - 1), null, true);
                $hasAttributes = false;
                while ($newPtr !== false && $tokens[$newPtr]['code'] === T_ATTRIBUTE_END) {
                    $hasAttributes = true;
                    $newPtr = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($tokens[$newPtr]['attribute_opener'] - 1), null, true);
                }

                if ($hasAttributes === true
                    && $newPtr !== false
                    && $tokens[$newPtr]['code'] === T_NEW
                    && $tokens[$newPtr]['line'] < $tokens[$checkToken]['line']
                ) {
                    $first       = $phpcsFile->findFirstOnLine(T_WHITESPACE, $newPtr, true);
                    $checkIndent = ($tokens[$first]['column'] - 1 + $this->indent);
                    if (isset($adjustments[$first]) === true) {
                        $checkIndent += $adjustments[$first];
                    }

                    $exact = true;
                }
            }

            // Jumbo: check for a property hook closer. At this point $checkToken is set.
            if ($checkToken !== null && isset($openPropertyHooks[$checkToken]) === true) {
                $opener = $openPropertyHooks[$checkToken];
                unset($openPropertyHooks[$checkToken]);

                if ($this->debug === true) {
                    $line = $tokens[$checkToken]['line'];
                    StatusWriter::write("Close property hook scope on line $line");
                }

                // Reset the indent to match the property declaration line.
                $first        = $phpcsFile->findFirstOnLine([T_WHITESPACE, T_INLINE_HTML], $opener, true);
                $openerIndent = ($tokens[$first]['column'] - 1);
                if (isset($adjustments[$first]) === true) {
                    $openerIndent += $adjustments[$first];
                }

                $currentIndent = $openerIndent;
                $setIndents[$checkToken] = $currentIndent;
                $checkIndent   = $openerIndent;
                $exact         = true;

                if ($this->debug === true) {
                    StatusWriter::write("=> indent set to $currentIndent by property hook closer $checkToken", 1);
                }
            }

            // Jumbo: a line starting a match arm is indented exactly once past the line the match's `(` is on, as
            // section 5.2 shows. The opening brace's own line can be a continuation line, when the subject is split.
            // Nothing else reports an arm indented too far. PER says nothing about a later condition in an arm, split
            // over lines, so that's not checked here. A match inside parentheses, such as a call's argument, is checked
            // too: only a line directly inside them is exempt, as for a scope opener above.
            if ($checkToken !== null
                && $exact === false
                && $this->isDirectlyInParentheses($tokens, $checkToken, $disableExactStack) === false
                && $this->startsMatchArm($phpcsFile, $checkToken) === true
            ) {
                $conditions  = $tokens[$checkToken]['conditions'];
                $match       = array_key_last($conditions);
                $anchor      = ($tokens[$match]['parenthesis_opener'] ?? $tokens[$match]['scope_opener']);
                $first       = $this->findFirstCodeOnLine($phpcsFile, $anchor);
                $checkIndent = ($tokens[$first]['column'] - 1 + $this->indent);
                if (isset($adjustments[$first]) === true) {
                    $checkIndent += $adjustments[$first];
                }

                $exact = true;
            }

            // Jumbo: a body's first line is indented exactly once past the line its opening brace is on, or that
            // brace's `)` opens on, as sections 2.4 and 5 require. Nothing else reports one indented too far.
            if ($checkToken !== null
                && $exact === false
                && $this->startsBody($phpcsFile, $checkToken) === true
            ) {
                $anchor = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($checkToken - 1), null, true);
                $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($anchor - 1), null, true);
                $label  = ($tokens[$anchor]['scope_condition'] ?? null);
                if ($tokens[$anchor]['code'] === T_COLON
                    && $label !== null
                    && in_array($tokens[$label]['code'], [T_CASE, T_DEFAULT], true) === true
                ) {
                    // A case condition may be split over lines, with or without parentheses, so the colon's own line
                    // can be a continuation line. Measure from the `case`.
                    $anchor = $label;
                } else if ($tokens[$before]['code'] === T_CLOSE_PARENTHESIS) {
                    $anchor = $tokens[$before]['parenthesis_opener'];
                } else {
                    // A return type is between the `)` and the brace, and it may be split over lines, so the brace's
                    // own line can be a continuation line. Measure from the parameter list's, or the use list's, `(`.
                    $owner = ($tokens[$anchor]['scope_condition'] ?? null);
                    if ($owner !== null
                        && in_array($tokens[$owner]['code'], [T_FUNCTION, T_CLOSURE], true) === true
                        && isset($tokens[$owner]['parenthesis_opener'], $tokens[$owner]['parenthesis_closer']) === true
                    ) {
                        $listOpener = $tokens[$owner]['parenthesis_opener'];
                        $use        = $phpcsFile->findNext(T_USE, ($tokens[$owner]['parenthesis_closer'] + 1), $anchor);
                        if ($use !== false && isset($tokens[$use]['parenthesis_opener']) === true) {
                            $listOpener = $tokens[$use]['parenthesis_opener'];
                        }

                        $anchor = $listOpener;
                    }
                }

                $first       = $this->findFirstCodeOnLine($phpcsFile, $anchor);
                $checkIndent = ($tokens[$first]['column'] - 1 + $this->indent);
                if (isset($adjustments[$first]) === true) {
                    $checkIndent += $adjustments[$first];
                }

                $exact = true;
            }

            // Jumbo: a comment on its own line between an array's elements is indented exactly once past the line the
            // array opens on, as Generic.Arrays.ArrayIndent sets for the elements.
            if ($checkToken !== null && isset(Tokens::COMMENT_TOKENS[$tokens[$checkToken]['code']]) === true) {
                $arrayOpener = LayoutHelper::findArrayOfComment($phpcsFile, $checkToken);
                if ($arrayOpener !== null) {
                    $first       = $this->findFirstCodeOnLine($phpcsFile, $arrayOpener);
                    $checkIndent = ($tokens[$first]['column'] - 1 + $this->indent);
                    if (isset($adjustments[$first]) === true) {
                        $checkIndent += $adjustments[$first];
                    }

                    $exact = true;
                }
            }

            /*
                The indent of the line is checked by the following IF block.

                Up until now, we've just been figuring out what the indent
                of this line should be.

                After this IF block, we adjust the indent again for
                the checking of future lines
            */

            if ($checkToken !== null
                && isset($this->ignoreIndentation[$tokens[$checkToken]['code']]) === false
                // Jumbo: a line inside a block comment, after its first, isn't checked.
                && $this->isInsideBlockComment($tokens, $checkToken) === false
                // Jumbo: the closing brace of a block in a case, with statements after it, isn't checked.
                && $this->closesBlockInCase($tokens, $checkToken) === false
                && (($tokenIndent !== $checkIndent && $exact === true)
                || ($tokenIndent < $checkIndent && $exact === false))
            ) {
                $type  = 'IncorrectExact';
                $error = 'Line indented incorrectly; expected ';
                if ($exact === false) {
                    $error .= 'at least ';
                    $type   = 'Incorrect';
                }

                if ($this->tabIndent === true) {
                    $expectedTabs = floor($checkIndent / $this->tabWidth);
                    $foundTabs    = floor($tokenIndent / $this->tabWidth);
                    $foundSpaces  = ($tokenIndent - ($foundTabs * $this->tabWidth));
                    if ($foundSpaces > 0) {
                        if ($foundTabs > 0) {
                            $error .= '%s tabs, found %s tabs and %s spaces';
                            $data   = [
                                $expectedTabs,
                                $foundTabs,
                                $foundSpaces,
                            ];
                        } else {
                            $error .= '%s tabs, found %s spaces';
                            $data   = [
                                $expectedTabs,
                                $foundSpaces,
                            ];
                        }
                    } else {
                        $error .= '%s tabs, found %s';
                        $data   = [
                            $expectedTabs,
                            $foundTabs,
                        ];
                    }
                } else {
                    $error .= '%s spaces, found %s';
                    $data   = [
                        $checkIndent,
                        $tokenIndent,
                    ];
                }

                if ($this->debug === true) {
                    $line    = $tokens[$checkToken]['line'];
                    $message = vsprintf($error, $data);
                    StatusWriter::write("[Line $line] $message");
                }

                // Assume the change would be applied and continue
                // checking indents under this assumption. This gives more
                // technically accurate error messages.
                $adjustments[$checkToken] = ($checkIndent - $tokenIndent);

                $fix = $phpcsFile->addFixableError($error, $checkToken, $type, $data);
                if ($fix === true || $this->debug === true) {
                    $accepted = $this->adjustIndent($phpcsFile, $checkToken, $checkIndent, ($checkIndent - $tokenIndent));

                    if ($accepted === true && $this->debug === true) {
                        $line = $tokens[$checkToken]['line'];
                        $type = $tokens[$checkToken]['type'];
                        StatusWriter::write('=> add adjustment of ' . $adjustments[$checkToken] . " for token $checkToken ($type) on line $line", 1);
                    }
                }
            }

            if ($checkToken !== null) {
                $i = $checkToken;
            }

            // Don't check indents exactly between arrays as they tend to have custom rules.
            if ($tokens[$i]['code'] === T_OPEN_SHORT_ARRAY) {
                $disableExactStack[$tokens[$i]['bracket_closer']] = $tokens[$i]['bracket_closer'];
                $disableExactEnd = max($disableExactEnd, $tokens[$i]['bracket_closer']);
                if ($this->debug === true) {
                    $line    = $tokens[$i]['line'];
                    $type    = $tokens[$disableExactEnd]['type'];
                    $endLine = $tokens[$disableExactEnd]['line'];
                    StatusWriter::write("Opening short array bracket found on line $line");
                    if ($disableExactEnd === $tokens[$i]['bracket_closer']) {
                        StatusWriter::write("=> disabling exact indent checking until $disableExactEnd ($type) on line $endLine", 1);
                    } else {
                        StatusWriter::write("=> continuing to disable exact indent checking until $disableExactEnd ($type) on line $endLine", 1);
                    }
                }
            }

            // Completely skip here/now docs as the indent is a part of the
            // content itself.
            if ($tokens[$i]['code'] === T_START_HEREDOC
                || $tokens[$i]['code'] === T_START_NOWDOC
            ) {
                if ($this->debug === true) {
                    $line = $tokens[$i]['line'];
                    StatusWriter::write("Here/nowdoc found on line $line");
                }

                $i    = $phpcsFile->findNext([T_END_HEREDOC, T_END_NOWDOC], ($i + 1));
                $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($i + 1), null, true);
                if ($tokens[$next]['code'] === T_COMMA) {
                    $i = $next;
                }

                if ($this->debug === true) {
                    $line = $tokens[$i]['line'];
                    $type = $tokens[$i]['type'];
                    StatusWriter::write("* skipping to token $i ($type) on line $line *", 1);
                }

                continue;
            }

            // Completely skip multi-line strings as the indent is a part of the
            // content itself.
            if ($tokens[$i]['code'] === T_CONSTANT_ENCAPSED_STRING
                || $tokens[$i]['code'] === T_DOUBLE_QUOTED_STRING
            ) {
                $nextNonTextString = $phpcsFile->findNext($tokens[$i]['code'], ($i + 1), null, true);
                if ($nextNonTextString !== false) {
                    $i = ($nextNonTextString - 1);
                }

                continue;
            }

            // Completely skip doc comments as they tend to have complex
            // indentation rules.
            if ($tokens[$i]['code'] === T_DOC_COMMENT_OPEN_TAG) {
                $i = $tokens[$i]['comment_closer'];
                continue;
            }

            // Open tags reset the indent level.
            if ($tokens[$i]['code'] === T_OPEN_TAG
                || $tokens[$i]['code'] === T_OPEN_TAG_WITH_ECHO
            ) {
                if ($this->debug === true) {
                    $line = $tokens[$i]['line'];
                    StatusWriter::write("Open PHP tag found on line $line");
                }

                if ($checkToken === null) {
                    $first         = $phpcsFile->findFirstOnLine(T_WHITESPACE, $i, true);
                    $currentIndent = (strlen($tokens[$first]['content']) - strlen(ltrim($tokens[$first]['content'])));
                } else {
                    $currentIndent = ($tokens[$i]['column'] - 1);
                }

                $lastOpenTag = $i;

                if (isset($adjustments[$i]) === true) {
                    $currentIndent += $adjustments[$i];
                }

                // Make sure it is divisible by our expected indent.
                $currentIndent  = (int) (ceil($currentIndent / $this->indent) * $this->indent);
                $setIndents[$i] = $currentIndent;

                // Jumbo: the code in a block may be indented once past its opening tag.
                if ($this->isBlockIndentedPastTag($phpcsFile, $i, $currentIndent) === true) {
                    $currentIndent += $this->indent;
                }

                if ($this->debug === true) {
                    $type = $tokens[$i]['type'];
                    StatusWriter::write("=> indent set to $currentIndent by token $i ($type)", 1);
                }

                continue;
            }

            // Close tags reset the indent level, unless they are closing a tag
            // opened on the same line.
            if ($tokens[$i]['code'] === T_CLOSE_TAG) {
                if ($this->debug === true) {
                    $line = $tokens[$i]['line'];
                    StatusWriter::write("Close PHP tag found on line $line");
                }

                if ($tokens[$lastOpenTag]['line'] !== $tokens[$i]['line']) {
                    $currentIndent = ($tokens[$i]['column'] - 1);
                    $lastCloseTag  = $i;
                } else {
                    if ($lastCloseTag === null) {
                        $currentIndent = 0;
                    } else {
                        $currentIndent = ($tokens[$lastCloseTag]['column'] - 1);
                    }
                }

                if (isset($adjustments[$i]) === true) {
                    $currentIndent += $adjustments[$i];
                }

                // Make sure it is divisible by our expected indent.
                $currentIndent  = (int) (ceil($currentIndent / $this->indent) * $this->indent);
                $setIndents[$i] = $currentIndent;

                if ($this->debug === true) {
                    $type = $tokens[$i]['type'];
                    StatusWriter::write("=> indent set to $currentIndent by token $i ($type)", 1);
                }

                continue;
            }

            // Anon classes and functions set the indent based on their own indent level.
            if ($tokens[$i]['code'] === T_CLOSURE || $tokens[$i]['code'] === T_ANON_CLASS) {
                $closer = $tokens[$i]['scope_closer'];
                if ($tokens[$i]['line'] === $tokens[$closer]['line']) {
                    if ($this->debug === true) {
                        $type = str_replace('_', ' ', strtolower(substr($tokens[$i]['type'], 2)));
                        $line = $tokens[$i]['line'];
                        StatusWriter::write("* ignoring single-line $type on line $line *");
                    }

                    $i = $closer;
                    continue;
                }

                if ($this->debug === true) {
                    $type = str_replace('_', ' ', strtolower(substr($tokens[$i]['type'], 2)));
                    $line = $tokens[$i]['line'];
                    StatusWriter::write("Open $type on line $line");
                }

                $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $i, true);
                if ($this->debug === true) {
                    $line = $tokens[$first]['line'];
                    $type = $tokens[$first]['type'];
                    StatusWriter::write("* first token is $first ($type) on line $line *", 1);
                }

                while ($tokens[$first]['code'] === T_CONSTANT_ENCAPSED_STRING
                    && $tokens[($first - 1)]['code'] === T_CONSTANT_ENCAPSED_STRING
                ) {
                    $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, ($first - 1), true);
                    if ($this->debug === true) {
                        $line = $tokens[$first]['line'];
                        $type = $tokens[$first]['type'];
                        StatusWriter::write("* found multi-line string; amended first token is $first ($type) on line $line *", 1);
                    }
                }

                $currentIndent = (($tokens[$first]['column'] - 1) + $this->indent);
                $openScopes[$tokens[$i]['scope_closer']] = $tokens[$i]['scope_condition'];
                if ($this->debug === true) {
                    $closerToken    = $tokens[$i]['scope_closer'];
                    $closerLine     = $tokens[$closerToken]['line'];
                    $closerType     = $tokens[$closerToken]['type'];
                    $conditionToken = $tokens[$i]['scope_condition'];
                    $conditionLine  = $tokens[$conditionToken]['line'];
                    $conditionType  = $tokens[$conditionToken]['type'];
                    StatusWriter::write("=> added open scope $closerToken ($closerType) on line $closerLine, pointing to condition $conditionToken ($conditionType) on line $conditionLine", 1);
                }

                if (isset($adjustments[$first]) === true) {
                    $currentIndent += $adjustments[$first];
                }

                // Make sure it is divisible by our expected indent.
                $currentIndent = (int) (floor($currentIndent / $this->indent) * $this->indent);
                $i = $tokens[$i]['scope_opener'];
                $setIndents[$i] = $currentIndent;

                if ($this->debug === true) {
                    $type = $tokens[$i]['type'];
                    StatusWriter::write("=> indent set to $currentIndent by token $i ($type)", 1);
                }

                continue;
            }

            // Scope openers increase the indent level.
            if (isset($tokens[$i]['scope_condition']) === true
                && isset($tokens[$i]['scope_opener']) === true
                && $tokens[$i]['scope_opener'] === $i
            ) {
                $closer = $tokens[$i]['scope_closer'];
                if ($tokens[$i]['line'] === $tokens[$closer]['line']) {
                    if ($this->debug === true) {
                        $line = $tokens[$i]['line'];
                        $type = $tokens[$i]['type'];
                        StatusWriter::write("* ignoring single-line $type on line $line *");
                    }

                    // Jumbo: never move back. After a braced case body, the next label's closer is the `}` before
                    // it, so the original's `$i = $closer;` looped forever.
                    $i = max($i, $closer);
                    // Jumbo: end of change.
                    continue;
                }

                $condition = $tokens[$tokens[$i]['scope_condition']]['code'];

                if (isset(Tokens::SCOPE_OPENERS[$condition]) === true
                    && in_array($condition, $this->nonIndentingScopes, true) === false
                ) {
                    if ($this->debug === true) {
                        $line = $tokens[$i]['line'];
                        $type = $tokens[$tokens[$i]['scope_condition']]['type'];
                        StatusWriter::write("Open scope ($type) on line $line");
                    }

                    $currentIndent += $this->indent;
                    $setIndents[$i] = $currentIndent;
                    $openScopes[$tokens[$i]['scope_closer']] = $tokens[$i]['scope_condition'];
                    if ($this->debug === true) {
                        $closerToken    = $tokens[$i]['scope_closer'];
                        $closerLine     = $tokens[$closerToken]['line'];
                        $closerType     = $tokens[$closerToken]['type'];
                        $conditionToken = $tokens[$i]['scope_condition'];
                        $conditionLine  = $tokens[$conditionToken]['line'];
                        $conditionType  = $tokens[$conditionToken]['type'];
                        StatusWriter::write("=> added open scope $closerToken ($closerType) on line $closerLine, pointing to condition $conditionToken ($conditionType) on line $conditionLine", 1);
                    }

                    if ($this->debug === true) {
                        $type = $tokens[$i]['type'];
                        StatusWriter::write("=> indent set to $currentIndent by token $i ($type)", 1);
                    }

                    continue;
                }
            }

            // Closing an anon class, closure, match, or arrow function.
            // Each may be returned, which can confuse control structures that
            // use return as a closer, like CASE statements.
            if (isset($tokens[$i]['scope_condition']) === true
                && $tokens[$i]['scope_closer'] === $i
                && ($tokens[$tokens[$i]['scope_condition']]['code'] === T_CLOSURE
                || $tokens[$tokens[$i]['scope_condition']]['code'] === T_ANON_CLASS
                || $tokens[$tokens[$i]['scope_condition']]['code'] === T_MATCH
                || $tokens[$tokens[$i]['scope_condition']]['code'] === T_FN)
            ) {
                if ($this->debug === true) {
                    $type = str_replace('_', ' ', strtolower(substr($tokens[$tokens[$i]['scope_condition']]['type'], 2)));
                    $line = $tokens[$i]['line'];
                    StatusWriter::write("Close $type on line $line");
                }

                $prev = false;

                $parens = 0;
                if (isset($tokens[$i]['nested_parenthesis']) === true
                    && empty($tokens[$i]['nested_parenthesis']) === false
                ) {
                    $parens = $tokens[$i]['nested_parenthesis'];
                    end($parens);
                    $parens = key($parens);
                    if ($this->debug === true) {
                        $line = $tokens[$parens]['line'];
                        StatusWriter::write("* token has nested parenthesis $parens on line $line *", 1);
                    }
                }

                $condition = 0;
                if (isset($tokens[$i]['conditions']) === true
                    && empty($tokens[$i]['conditions']) === false
                ) {
                    $condition = $tokens[$i]['conditions'];
                    end($condition);
                    $condition = key($condition);
                    if ($this->debug === true) {
                        $line = $tokens[$condition]['line'];
                        $type = $tokens[$condition]['type'];
                        StatusWriter::write("* token is inside condition $condition ($type) on line $line *", 1);
                    }
                }

                if ($parens > $condition) {
                    if ($this->debug === true) {
                        StatusWriter::write('* using parenthesis *', 1);
                    }

                    $prev      = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($parens - 1), null, true);
                    $condition = 0;
                } elseif ($condition > 0) {
                    if ($this->debug === true) {
                        StatusWriter::write('* using condition *', 1);
                    }

                    $prev   = $condition;
                    $parens = 0;
                }

                if ($prev === false) {
                    $prev = $phpcsFile->findPrevious([T_EQUAL, T_RETURN], ($tokens[$i]['scope_condition'] - 1), null, false, null, true);
                    if ($prev === false) {
                        $prev = $i;
                        if ($this->debug === true) {
                            StatusWriter::write('* could not find a previous T_EQUAL or T_RETURN token; will use current token *', 1);
                        }
                    }
                }

                if ($this->debug === true) {
                    $line = $tokens[$prev]['line'];
                    $type = $tokens[$prev]['type'];
                    StatusWriter::write("* previous token is $type on line $line *", 1);
                }

                $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $prev, true);
                if ($this->debug === true) {
                    $line = $tokens[$first]['line'];
                    $type = $tokens[$first]['type'];
                    StatusWriter::write("* first token on line $line is $first ($type) *", 1);
                }

                $prev = $phpcsFile->findStartOfStatement($first);
                if ($prev !== $first) {
                    // This is not the start of the statement.
                    if ($this->debug === true) {
                        $line = $tokens[$prev]['line'];
                        $type = $tokens[$prev]['type'];
                        StatusWriter::write("* amended previous is $type on line $line *", 1);
                    }

                    $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $prev, true);
                    if ($this->debug === true) {
                        $line = $tokens[$first]['line'];
                        $type = $tokens[$first]['type'];
                        StatusWriter::write("* amended first token is $first ($type) on line $line *", 1);
                    }
                }

                $currentIndent = ($tokens[$first]['column'] - 1);
                if ($condition > 0) {
                    $currentIndent += $this->indent;
                }

                if (isset($tokens[$first]['scope_closer']) === true
                    && $tokens[$first]['scope_closer'] === $first
                ) {
                    if ($this->debug === true) {
                        StatusWriter::write('* first token is a scope closer *', 1);
                    }

                    if ($condition === 0 || $tokens[$condition]['scope_opener'] < $first) {
                        $currentIndent = $setIndents[$first];
                    } elseif ($this->debug === true) {
                        StatusWriter::write('* ignoring scope closer *', 1);
                    }
                }

                // Make sure it is divisible by our expected indent.
                $currentIndent      = (int) (ceil($currentIndent / $this->indent) * $this->indent);
                $setIndents[$first] = $currentIndent;

                if ($this->debug === true) {
                    $type = $tokens[$first]['type'];
                    StatusWriter::write("=> indent set to $currentIndent by token $first ($type)", 1);
                }
            }
        }

        // Don't process the rest of the file.
        return $phpcsFile->numTokens;
    }


    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile All the tokens found in the document.
     * @param int                         $stackPtr  The position of the current token
     *                                               in the stack passed in $tokens.
     * @param int                         $length    The length of the new indent.
     * @param int                         $change    The difference in length between
     *                                               the old and new indent.
     *
     * @return bool
     */
    protected function adjustIndent(File $phpcsFile, int $stackPtr, int $length, int $change)
    {
        $tokens = $phpcsFile->getTokens();

        // We don't adjust indents outside of PHP.
        if ($tokens[$stackPtr]['code'] === T_INLINE_HTML) {
            return false;
        }

        $padding = '';
        if ($length > 0) {
            if ($this->tabIndent === true) {
                $numTabs = floor($length / $this->tabWidth);
                if ($numTabs > 0) {
                    $numSpaces = ($length - ($numTabs * $this->tabWidth));
                    $padding   = str_repeat("\t", $numTabs) . str_repeat(' ', $numSpaces);
                }
            } else {
                $padding = str_repeat(' ', $length);
            }
        }

        if ($tokens[$stackPtr]['column'] === 1) {
            $trimmed  = ltrim($tokens[$stackPtr]['content']);
            $accepted = $phpcsFile->fixer->replaceToken($stackPtr, $padding . $trimmed);
        } else {
            // Easier to just replace the entire indent.
            $accepted = $phpcsFile->fixer->replaceToken(($stackPtr - 1), $padding);
        }

        if ($accepted === false) {
            return false;
        }

        if ($tokens[$stackPtr]['code'] === T_DOC_COMMENT_OPEN_TAG) {
            // We adjusted the start of a comment, so adjust the rest of it
            // as well so the alignment remains correct.
            for ($x = ($stackPtr + 1); $x < $tokens[$stackPtr]['comment_closer']; $x++) {
                if ($tokens[$x]['column'] !== 1) {
                    continue;
                }

                $length = 0;
                if ($tokens[$x]['code'] === T_DOC_COMMENT_WHITESPACE) {
                    $length = $tokens[$x]['length'];
                }

                $padding = ($length + $change);
                if ($padding > 0) {
                    if ($this->tabIndent === true) {
                        $numTabs   = floor($padding / $this->tabWidth);
                        $numSpaces = ($padding - ($numTabs * $this->tabWidth));
                        $padding   = str_repeat("\t", $numTabs) . str_repeat(' ', $numSpaces);
                    } else {
                        $padding = str_repeat(' ', $padding);
                    }
                } else {
                    $padding = '';
                }

                $phpcsFile->fixer->replaceToken($x, $padding);
                if ($this->debug === true) {
                    $length = strlen($padding);
                    $line   = $tokens[$x]['line'];
                    $type   = $tokens[$x]['type'];
                    StatusWriter::write("=> Indent adjusted to $length for $type on line $line", 1);
                }
            }
        }

        return true;
    }


    /**
     * Jumbo: checks whether a block's code starts one level past its opening tag. PER Coding Style 3.1, section 3,
     * does that in its own example, so a block may use either 0 or 1 levels. It must have a closing tag, so this
     * doesn't apply to a PHP file's code, and not be inside a scope, where the scope sets the indent.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $tagPtr    The position of the opening tag.
     * @param int                         $tagIndent The opening tag's indent.
     *
     * @return bool
     */
    private function isBlockIndentedPastTag(File $phpcsFile, int $tagPtr, int $tagIndent)
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$tagPtr]['conditions'] !== []) {
            return false;
        }

        $first = $phpcsFile->findNext(T_WHITESPACE, ($tagPtr + 1), null, true);
        $close = $phpcsFile->findNext(T_CLOSE_TAG, ($tagPtr + 1));
        if ($first === false || $close === false || $first === $close) {
            return false;
        }

        return $tokens[$first]['line'] !== $tokens[$tagPtr]['line']
            && ($tokens[$first]['column'] - 1) === ($tagIndent + $this->indent);
    }


    /**
     * Jumbo: finds the first token on a line, passing whitespace and any inline HTML that's only an indent, so a line
     * starting with an indented PHP opening tag, as in a template, is measured from the tag, not column 1.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of a token on the line.
     *
     * @return int
     */
    private function findFirstCodeOnLine(File $phpcsFile, int $stackPtr)
    {
        $tokens = $phpcsFile->getTokens();
        $first  = $phpcsFile->findFirstOnLine(T_WHITESPACE, $stackPtr, true);
        if ($tokens[$first]['code'] === T_INLINE_HTML && trim($tokens[$first]['content']) === '') {
            return ($first + 1);
        }

        return $first;
    }


    /**
     * Jumbo: checks whether a token is the first code in a body: it follows a scope's opening brace, or a `case` or
     * `default` colon.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the token.
     *
     * @return bool
     */
    private function startsBody(File $phpcsFile, int $stackPtr)
    {
        $tokens   = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
        if ($previous === false) {
            return false;
        }

        if (isset($this->propertyHookScopes[$previous]) === true) {
            return $this->propertyHookScopes[$previous] !== $stackPtr;
        }

        if (isset($tokens[$previous]['scope_opener']) === false
            || $tokens[$previous]['scope_opener'] !== $previous
            || $tokens[$previous]['scope_closer'] === $stackPtr
        ) {
            return false;
        }

        return in_array($tokens[$previous]['code'], [T_OPEN_CURLY_BRACKET, T_COLON], true);
    }


    /**
     * Jumbo: checks whether a token is directly inside parentheses that are still open, not in a deeper scope inside
     * them, where exact indents aren't checked.
     *
     * @param array<int, array<string, mixed>> $tokens            The file's tokens.
     * @param int                              $stackPtr          The position of the token.
     * @param array<int, int>                  $disableExactStack The closers of the parentheses opened so far.
     *
     * @return bool
     */
    private function isDirectlyInParentheses(array $tokens, int $stackPtr, array $disableExactStack)
    {
        foreach ($disableExactStack as $closer) {
            if ($closer > $stackPtr && $tokens[$stackPtr]['conditions'] === $tokens[$closer]['conditions']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Jumbo: checks whether a token starts a match arm: it follows the match's opening brace, or the comma that ends
     * the arm before it, and not a comma between two conditions in one arm.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the token.
     *
     * @return bool
     */
    private function startsMatchArm(File $phpcsFile, int $stackPtr)
    {
        $tokens     = $phpcsFile->getTokens();
        $conditions = $tokens[$stackPtr]['conditions'];
        $match      = array_key_last($conditions);
        if ($match === null || $conditions[$match] !== T_MATCH) {
            return false;
        }

        $opener   = $tokens[$match]['scope_opener'];
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
        if ($previous === $opener) {
            return true;
        }

        if ($tokens[$previous]['code'] !== T_COMMA) {
            return false;
        }

        // An arm's comma has a => before it, with no comma between them. A bracket opened and not closed before the
        // comma holds it, so the comma is inside the arm's value, as after the last element of an array in a ternary.
        $openers = [T_OPEN_PARENTHESIS, T_OPEN_SHORT_ARRAY, T_OPEN_SQUARE_BRACKET, T_OPEN_CURLY_BRACKET];
        for ($i = ($previous - 1); $i > $opener; $i--) {
            if (in_array($tokens[$i]['code'], $openers, true) === true) {
                return false;
            }

            if ($tokens[$i]['code'] === T_MATCH_ARROW) {
                return true;
            }

            if ($tokens[$i]['code'] === T_COMMA) {
                return false;
            }

            if (isset($tokens[$i]['parenthesis_opener']) === true && $tokens[$i]['parenthesis_opener'] < $i) {
                $i = $tokens[$i]['parenthesis_opener'];
            } elseif (isset($tokens[$i]['bracket_opener']) === true && $tokens[$i]['bracket_opener'] < $i) {
                $i = $tokens[$i]['bracket_opener'];
            }
        }

        return false;
    }

    /**
     * Jumbo: check whether a token is the closing brace of a block in a `case` or `default` that has statements
     * after it, before the next label or the end of the switch.
     *
     * @param array<int, array<string, mixed>> $tokens The file's tokens.
     * @param int $ptr The position of the token.
     * @return bool True if it is.
     */
    private function closesBlockInCase(array $tokens, int $ptr): bool
    {
        if ($tokens[$ptr]['code'] !== T_CLOSE_CURLY_BRACKET || isset($tokens[$ptr]['scope_condition']) === false) {
            return false;
        }

        $owner = $tokens[$tokens[$ptr]['scope_condition']]['code'];
        if ($owner !== T_CASE && $owner !== T_DEFAULT) {
            return false;
        }

        $next = ($ptr + 1);
        while (isset($tokens[$next]) === true && isset(Tokens::EMPTY_TOKENS[$tokens[$next]['code']]) === true) {
            $next++;
        }

        if (isset($tokens[$next]) === false) {
            return false;
        }

        $labelsAndEnd = [T_CASE, T_DEFAULT, T_CLOSE_CURLY_BRACKET, T_ENDSWITCH];

        return in_array($tokens[$next]['code'], $labelsAndEnd, true) === false;
    }

    /**
     * Jumbo: checks whether a token is a line of a block comment after its first line.
     *
     * @param array<int, array<string, mixed>> $tokens The token stack.
     * @param int $ptr The position of the first token on a line.
     * @return bool True if it is.
     */
    private function isInsideBlockComment(array $tokens, int $ptr): bool
    {
        if ($tokens[$ptr]['code'] !== T_COMMENT || str_starts_with($tokens[$ptr]['content'], '/*')) {
            return false;
        }

        for ($i = ($ptr - 1); $i >= 0 && $tokens[$i]['code'] === T_COMMENT; $i--) {
            if (str_starts_with($tokens[$i]['content'], '/*')) {
                return !str_contains($tokens[$i]['content'], '*/');
            }
        }

        return false;
    }
}
